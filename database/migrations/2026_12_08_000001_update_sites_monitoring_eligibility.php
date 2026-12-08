<?php

use App\Modules\Monitoring\Services\MonitorManager;
use App\Modules\Monitoring\Services\MonitoringTime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL commits DDL independently. Allow a retry after the column was added.
        if (! Schema::hasColumn('monitoring_states', 'http_context')) {
            Schema::table('monitoring_states', fn (Blueprint $table) => $table->json('http_context')->nullable());
        }
        MonitoringTime::session();
        DB::transaction(function () {
            $manager = app(MonitorManager::class);
            $partner = DB::table('statuses')->where('code', 'partner')->value('id');
            if ($partner !== null) {
                $production = DB::table('statuses')->where('code', 'prod')->value('id');
                if ($production === null && DB::table('sites')->where('status_id', $partner)->exists()) {
                    $name = 'Production';
                    for ($suffix = 1; DB::table('statuses')->where('name', $name)->exists(); $suffix++) {
                        $name = 'Production ('.$suffix.')';
                    }
                    $production = DB::table('statuses')->insertGetId([
                        'code' => 'prod', 'name' => $name, 'color' => '#0b5ed7', 'sort_order' => 2,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('sites')->where('status_id', $partner)->select('id')->chunkById(100, function ($sites) use ($manager) {
                    foreach ($sites as $site) {
                        $manager->syncEligibility($site->id);
                    }
                });
                DB::table('sites')->where('status_id', $partner)->update(['status_id' => $production]);
                DB::table('statuses')->where('id', $partner)->delete();
            }
            DB::table('monitoring_monitors as m')->join('monitoring_states as s', 's.monitor_id', '=', 'm.id')
                ->where('m.type', 'tcp')->where(fn ($query) => $query->where('m.enabled', true)->orWhereNotNull('s.period_id'))
                ->select('m.id')->chunkById(100, function ($monitors) use ($manager) {
                    foreach ($monitors as $monitor) {
                        $manager->reset($monitor->id, 'tcp_retired', false);
                        DB::table('monitoring_monitors')->where('id', $monitor->id)->update(['enabled' => false]);
                    }
                }, 'm.id', 'id');
            DB::table('sites')->select('id')->chunkById(100, function ($sites) use ($manager) {
                foreach ($sites as $site) {
                    $manager->syncEligibility($site->id);
                }
            });
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Restore a coordinated pre-deployment backup to reverse the Partner conversion and TCP retirement.');
    }
};
