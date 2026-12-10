<?php

namespace App\Modules\Monitoring\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HttpAdmission
{
    private const LEASES = 'monitoring_http_leases';
    private const LIMITS = 'monitoring_http_limits';

    public static function setting(string $name, int $min, int $max): int
    {
        return max($min, min($max, (int) config('monitoring.http.'.$name)));
    }

    public function acquire(int $monitorId): string
    {
        return $this->locked(function (CarbonImmutable $now) use ($monitorId) {
            $active = $this->active($now);
            if ((clone $active)->where('monitor_id', $monitorId)->exists()) {
                throw $this->busy('monitor_busy', $now);
            }
            if ($active->count() >= self::setting('concurrency', 1, 16)) {
                throw $this->busy('global_limit', $now);
            }

            $token = Str::random(40);
            DB::table(self::LEASES)->updateOrInsert(['monitor_id' => $monitorId], [
                'token' => $token,
                'expires_at' => MonitoringTime::store($now->addSeconds(120)),
                'hostname_key' => null,
                'endpoint_key' => null,
            ]);

            return $token;
        });
    }

    public function startHop(string $token, array $target, string $url): void
    {
        $hostname = hash('sha256', 'host:'.strtolower(rtrim($target['host'], '.')));
        $endpoint = hash('sha256', 'endpoint:'.bin2hex(inet_pton($target['ip'])).':'.$target['port']);
        $origin = $this->originKey($target, $url);

        $this->locked(function (CarbonImmutable $now) use ($token, $hostname, $endpoint, $origin) {
            $active = $this->active($now);
            if (! (clone $active)->where('token', $token)->exists()) {
                throw $this->busy('probe_lease_expired', $now);
            }
            $limits = DB::table(self::LIMITS)->whereIn('scope', [$hostname, $endpoint, $origin])
                ->where('available_at', '>', MonitoringTime::store($now))->get()->keyBy('scope');
            foreach ([$origin => 'retry_after', $hostname => 'hostname_limit', $endpoint => 'endpoint_limit'] as $scope => $reason) {
                // A bounded redirect chain can continue through its own pacing window.
                if (isset($limits[$scope]) && $limits[$scope]->owner !== $token) {
                    throw new HttpProbeDeferred($limits[$scope]->reason ?? $reason, MonitoringTime::parse($limits[$scope]->available_at));
                }
            }
            foreach (['hostname' => $hostname, 'endpoint' => $endpoint] as $kind => $key) {
                if ((clone $active)->where('token', '<>', $token)->where($kind.'_key', $key)->count()
                    >= self::setting($kind.'_concurrency', 1, 16)) {
                    throw $this->busy($kind.'_limit', $now);
                }
            }

            DB::table(self::LEASES)->where('token', $token)->update([
                'hostname_key' => $hostname,
                'endpoint_key' => $endpoint,
            ]);
            $this->pace($hostname, $token, $now, self::setting('hostname_gap_ms', 0, 5000));
            $this->pace($endpoint, $token, $now, self::setting('endpoint_gap_ms', 0, 5000));
        });
    }

    public function finishHop(string $token, array $target, string $url, ?CarbonImmutable $retryUntil, ?string $reason): void
    {
        $this->locked(function (CarbonImmutable $now) use ($token, $target, $url, $retryUntil, $reason) {
            $lease = $this->active($now)->where('token', $token);
            if (! $lease->exists()) {
                return;
            }
            if ($retryUntil && $retryUntil->gt($now)) {
                $key = $this->originKey($target, $url);
                $existing = DB::table(self::LIMITS)->where('scope', $key)->value('available_at');
                if (! $existing || $retryUntil->gt(MonitoringTime::parse($existing))) {
                    DB::table(self::LIMITS)->updateOrInsert(['scope' => $key], [
                        'available_at' => MonitoringTime::store($retryUntil), 'reason' => $reason,
                    ]);
                }
            }
            $lease->update(['hostname_key' => null, 'endpoint_key' => null]);
        });
    }

    public function release(int $monitorId, string $token): void
    {
        DB::table(self::LEASES)->where('monitor_id', $monitorId)->where('token', $token)->delete();
    }

    public function deniedCount(): int
    {
        return (int) DB::table(self::LIMITS)->where('scope', 'mutex')->value('denied_count');
    }

    public function prune(int $limit = 500): void
    {
        $this->locked(function (CarbonImmutable $now) use ($limit) {
            foreach ([self::LEASES => ['monitor_id', 'expires_at'], self::LIMITS => ['scope', 'available_at']] as $table => [$key, $expiry]) {
                $expired = DB::table($table)->where($expiry, '<=', MonitoringTime::store($now));
                $ids = (clone $expired)->orderBy($expiry)->limit($limit)->pluck($key);
                $expired->whereIn($key, $ids)->delete();
            }
        });
    }

    private function active(CarbonImmutable $now): \Illuminate\Database\Query\Builder
    {
        return DB::table(self::LEASES)->where('expires_at', '>', MonitoringTime::store($now));
    }

    private function locked(callable $operation): mixed
    {
        $result = DB::transaction(function () use ($operation) {
            $mutex = DB::table(self::LIMITS)->where('scope', 'mutex');
            if (! (clone $mutex)->lockForUpdate()->first()) {
                throw new \RuntimeException('Monitoring HTTP admission migration missing');
            }

            try {
                return $operation(MonitoringTime::now());
            } catch (HttpProbeDeferred $e) {
                // Admission denials occur before any lease or pacing mutation.
                $mutex->increment('denied_count');

                return $e;
            }
        }, 3);
        if ($result instanceof HttpProbeDeferred) {
            throw $result;
        }

        return $result;
    }

    private function originKey(array $target, string $url): string
    {
        return hash('sha256', 'origin:'.strtolower(parse_url($url, PHP_URL_SCHEME).':'.rtrim($target['host'], '.')).':'.$target['port']);
    }

    private function busy(string $reason, CarbonImmutable $now): HttpProbeDeferred
    {
        return new HttpProbeDeferred($reason, $now->addSeconds(self::setting('busy_retry_seconds', 1, 60)));
    }

    private function pace(string $scope, string $token, CarbonImmutable $now, int $milliseconds): void
    {
        if ($milliseconds > 0) {
            DB::table(self::LIMITS)->updateOrInsert(['scope' => $scope], [
                'available_at' => MonitoringTime::store($now->addMilliseconds($milliseconds)),
                'owner' => $token,
            ]);
        }
    }
}
