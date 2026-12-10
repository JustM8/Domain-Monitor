<?php

namespace App\Modules\Monitoring\Services;

use Carbon\CarbonImmutable;

final class HttpProbeDeferred extends \RuntimeException
{
    public function __construct(public readonly string $reason, public readonly CarbonImmutable $until)
    {
        parent::__construct($reason);
    }
}
