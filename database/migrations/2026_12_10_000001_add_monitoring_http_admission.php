<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('monitoring_http_leases')) {
            Schema::create('monitoring_http_leases', function (Blueprint $table) {
                $table->unsignedBigInteger('monitor_id')->primary();
                $table->string('token', 40)->unique();
                $table->dateTime('expires_at', 6)->index();
                $table->char('hostname_key', 64)->nullable()->index();
                $table->char('endpoint_key', 64)->nullable()->index();
            });
        }
        if (! Schema::hasTable('monitoring_http_limits')) {
            Schema::create('monitoring_http_limits', function (Blueprint $table) {
                $table->string('scope', 64)->primary();
                $table->dateTime('available_at', 6)->nullable()->index();
                $table->string('owner', 40)->nullable();
                $table->string('reason', 32)->nullable();
                $table->unsignedBigInteger('denied_count')->default(0);
            });
        }
        DB::table('monitoring_http_limits')->insertOrIgnore(['scope' => 'mutex']);
        if (! Schema::hasColumn('monitoring_states', 'http_deferred_until')) {
            Schema::table('monitoring_states', fn (Blueprint $table) => $table->dateTime('http_deferred_until', 6)->nullable());
        }
        if (! Schema::hasColumn('monitoring_states', 'http_defer_reason')) {
            Schema::table('monitoring_states', fn (Blueprint $table) => $table->string('http_defer_reason', 32)->nullable());
        }
        if (! Schema::hasColumn('monitoring_runs', 'http_metrics')) {
            Schema::table('monitoring_runs', fn (Blueprint $table) => $table->json('http_metrics')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('monitoring_runs', fn (Blueprint $table) => $table->dropColumn('http_metrics'));
        Schema::table('monitoring_states', fn (Blueprint $table) => $table->dropColumn(['http_deferred_until', 'http_defer_reason']));
        Schema::dropIfExists('monitoring_http_leases');
        Schema::dropIfExists('monitoring_http_limits');
    }
};
