<?php

namespace App\Modules\Monitoring\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class MonitoringEligibility
{
    public const TYPES = ['http', 'heartbeat'];

    public static function sites(): Builder
    {
        return DB::table('sites')->select('sites.id')->whereNull('sites.deleted_at')
            ->whereIn('sites.status_id', DB::table('statuses')->select('id')->where('code', 'prod'))
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('monitoring_monitors as primary_monitor')
                ->whereColumn('primary_monitor.site_id', 'sites.id')->where('primary_monitor.slot', 'primary_http')
                ->where('primary_monitor.enabled', true));
    }

    public static function monitors($query, string $table = 'monitoring_monitors')
    {
        return $query->whereIn($table.'.type', self::TYPES)->where($table.'.enabled', true)
            ->whereIn($table.'.site_id', self::sites());
    }

    public static function allows(object $monitor): bool
    {
        return $monitor->enabled && in_array($monitor->type, self::TYPES, true)
            && self::siteAllows($monitor->site_id);
    }

    public static function siteAllows(int $siteId): bool
    {
        return self::sites()->where('sites.id', $siteId)->exists();
    }
}
