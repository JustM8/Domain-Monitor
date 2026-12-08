<?php

namespace App\Modules\TelegramSupport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\TelegramSupport\Models\{SupportMessage, SupportTicket};
use App\Modules\TelegramSupport\Services\{SupportAttachment, SupportAttachmentException};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class SupportAttachmentController extends Controller
{
    public function __invoke(Request $request, SupportTicket $ticket, SupportMessage $message, SupportAttachment $attachments)
    {
        // Same permission as ticket Detail; binding IDs never replace membership checks.
        Gate::authorize('support.read', $ticket);
        abort_unless((int) $message->support_ticket_id === (int) $ticket->id, 404);
        $attachment = data_get($message->payload, 'attachment');
        $privateHeaders = ['Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache', 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff'];
        try {
            $file = $attachments->fetch(is_array($attachment) ? $attachment : []);
        } catch (SupportAttachmentException $exception) {
            return response()->view('portal.support.attachment-error', ['ticket' => $ticket, 'reason' => $exception->getMessage()], $exception->status, $privateHeaders);
        }
        $disposition = $file['preview'] && ! $request->boolean('download') ? 'inline' : 'attachment';
        $fallback = preg_replace('/[^A-Za-z0-9._ -]/', '_', Str::ascii($file['name'])) ?: 'attachment';
        $headers = $privateHeaders + [
            'Content-Type' => $file['mime'], 'Content-Length' => (string) $file['size'],
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $file['name'], $fallback),
            // Chromium's native PDF viewer cannot run under the CSP plugin sandbox flag.
            // Only byte-verified PDF gets this exception; all other bodies stay sandboxed.
            'Content-Security-Policy' => $file['mime'] === 'application/pdf' && $disposition === 'inline'
                ? "default-src 'none'; object-src 'self'; frame-ancestors 'self'"
                : "sandbox; default-src 'none'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN', 'Cross-Origin-Resource-Policy' => 'same-origin',
        ];
        return response()->stream(static function () use ($file): void {
            try { fpassthru($file['stream']); } finally { fclose($file['stream']); }
        }, 200, $headers);
    }
}
