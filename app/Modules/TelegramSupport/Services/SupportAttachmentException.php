<?php

namespace App\Modules\TelegramSupport\Services;

use RuntimeException;

final class SupportAttachmentException extends RuntimeException
{
    // Only static, user-safe messages. Never attach a transport exception with a token URL.
    public function __construct(string $message, public readonly int $status = 502)
    {
        parent::__construct($message);
    }
}
