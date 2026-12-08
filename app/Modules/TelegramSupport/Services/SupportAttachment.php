<?php

namespace App\Modules\TelegramSupport\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class SupportAttachment
{
    public const MAX_BYTES = 20 * 1024 * 1024;
    private const INLINE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

    /** @return array{stream:resource, size:int, mime:string, name:string, preview:bool} */
    public function fetch(array $attachment): array
    {
        $fileId = $attachment['file_id'] ?? null;
        if (! is_string($fileId) || trim($fileId) === '' || strlen($fileId) > 2048) {
            throw new SupportAttachmentException('Для цього вкладення не збережено придатний Telegram file_id. Старий файл отримати неможливо.', 404);
        }
        if ((int) ($attachment['file_size'] ?? 0) > self::MAX_BYTES) {
            throw $this->tooLarge();
        }
        $token = (string) config('telegram_support.bot_token');
        if (! preg_match('/\A[0-9]+:[A-Za-z0-9_-]+\z/', $token)) {
            throw new SupportAttachmentException('Завантаження вкладень тимчасово недоступне: перевірте налаштування Support-бота.', 503);
        }

        // Fixed trusted origin, no redirects, no user-provided URL and no transport logging.
        try {
            $response = Http::asJson()->connectTimeout(3)->timeout(8)->withOptions([
                'allow_redirects' => false, 'http_errors' => false, 'verify' => true, 'proxy' => '',
                'progress' => static function ($total, $downloaded): void {
                    if ($total > 256 * 1024 || $downloaded > 256 * 1024) throw new \RuntimeException('Metadata limit');
                },
            ])->post('https://api.telegram.org/bot'.$token.'/getFile', ['file_id' => $fileId]);
            $data = $response->json();
        } catch (\Throwable) {
            throw new SupportAttachmentException('Telegram не відповів вчасно. Спробуйте отримати вкладення пізніше.', 504);
        }
        if (! $response->successful() || ! is_array($data) || ($data['ok'] ?? false) !== true) {
            if (str_contains(strtolower((string) data_get($data, 'description', '')), 'file is too big')) throw $this->tooLarge();
            throw new SupportAttachmentException('Telegram не надав файл. Він може бути недоступним або застарілим. Спробуйте пізніше.', $response->status() === 429 ? 503 : 404);
        }
        $path = data_get($data, 'result.file_path');
        if (! is_string($path) || strlen($path) > 512 || ! preg_match('~\A[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*\z~', $path) || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
            throw new SupportAttachmentException('Telegram повернув некоректні дані файла. Повторіть спробу пізніше.');
        }
        if ((int) data_get($data, 'result.file_size', 0) > self::MAX_BYTES) throw $this->tooLarge();

        $temp = null;
        $body = null;
        try {
            $response = Http::connectTimeout(3)->timeout(15)->withHeaders(['Accept-Encoding' => 'identity'])->withOptions([
                'stream' => true, 'read_timeout' => 5, 'allow_redirects' => false,
                'http_errors' => false, 'verify' => true, 'proxy' => '', 'decode_content' => false,
            ])->get('https://api.telegram.org/file/bot'.$token.'/'.$path);
            $body = $response->toPsrResponse()->getBody();
            if (! $response->successful()) {
                throw new SupportAttachmentException('Файл недоступний у Telegram. Повторіть спробу пізніше.', 404);
            }
            if ((int) $response->header('Content-Length') > self::MAX_BYTES) throw $this->tooLarge();
            // Private, request-scoped spool; spills beyond 2 MiB and is closed on success/error.
            $temp = fopen('php://temp/maxmemory:2097152', 'w+b');
            if ($temp === false) throw new \RuntimeException('Temporary stream unavailable');
            $size = 0;
            $deadline = microtime(true) + 15;
            while (! $body->eof()) {
                if (microtime(true) > $deadline) throw new \RuntimeException('Read timeout');
                $chunk = $body->read(64 * 1024);
                if ($chunk === '' && ! $body->eof()) throw new \RuntimeException('Incomplete read');
                $size += strlen($chunk);
                if ($size > self::MAX_BYTES) throw $this->tooLarge();
                if (fwrite($temp, $chunk) !== strlen($chunk)) throw new \RuntimeException('Temporary write failed');
            }
            if ($size === 0) throw new SupportAttachmentException('Telegram повернув порожній файл.', 404);
            $expected = data_get($data, 'result.file_size');
            $length = $response->header('Content-Length');
            if (($expected !== null && (int) $expected !== $size) || ($length !== '' && (int) $length !== $size)) {
                throw new SupportAttachmentException('Не вдалося отримати файл повністю. Повторіть спробу пізніше.');
            }
            rewind($temp);
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer(fread($temp, 8192));
            rewind($temp);
            $preview = in_array($detected, self::INLINE_TYPES, true);
            $mime = $preview ? $detected : 'application/octet-stream';
            $name = $this->filename($attachment['file_name'] ?? basename($path), $preview ? $mime : null);
            return ['stream' => $temp, 'size' => $size, 'mime' => $mime, 'name' => $name, 'preview' => $preview];
        } catch (SupportAttachmentException $exception) {
            if (is_resource($temp)) fclose($temp);
            throw $exception;
        } catch (\Throwable) {
            if (is_resource($temp)) fclose($temp);
            throw new SupportAttachmentException('Не вдалося завершити завантаження. Telegram недоступний або перевищено час очікування.', 504);
        } finally {
            $body?->close();
        }
    }

    private function tooLarge(): SupportAttachmentException
    {
        return new SupportAttachmentException('Вкладення перевищує ліміт завантаження 20 МБ. Попросіть клієнта надіслати менший файл.', 413);
    }

    private function filename(mixed $name, ?string $mime): string
    {
        $name = basename(str_replace('\\', '/', is_string($name) ? $name : 'attachment'));
        $name = trim(preg_replace('/[^\pL\pN._ -]/u', '_', $name) ?? 'attachment', '. ');
        $name = Str::limit($name ?: 'attachment', 150, '');
        if ($mime !== null) {
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime];
            $name = pathinfo($name, PATHINFO_FILENAME).'.'.$extension;
        }
        return $name;
    }
}
