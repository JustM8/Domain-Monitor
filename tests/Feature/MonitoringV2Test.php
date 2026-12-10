<?php

namespace Tests\Feature;

use App\Modules\Monitoring\Services\MonitorCertificates;
use App\Modules\Monitoring\Services\HttpAdmission;
use App\Modules\Monitoring\Services\HttpProbe;
use App\Modules\Monitoring\Services\HttpProbeDeferred;
use App\Modules\Monitoring\Services\HttpProbeDiagnostics;
use App\Modules\Monitoring\Services\MonitorEvents;
use App\Modules\Monitoring\Services\MonitorHeartbeat;
use App\Modules\Monitoring\Services\MonitorHistory;
use App\Modules\Monitoring\Services\MonitoringSettings;
use App\Modules\Monitoring\Services\MonitoringTime;
use App\Modules\Monitoring\Services\MonitorManager;
use App\Modules\Monitoring\Services\MonitorRetention;
use App\Modules\Monitoring\Services\MonitorRunner;
use App\Modules\Shared\Http\OutboundAddressPolicy;
use App\Modules\Site\Services\SiteMetadataService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class MonitoringV2Test extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-05 10:00:00', 'UTC'));
        $this->app->instance(\App\Modules\Monitoring\Services\MonitoringAddressPolicy::class, new class extends \App\Modules\Monitoring\Services\MonitoringAddressPolicy
        {
            protected function resolve(string $host): array
            {
                return ['93.184.216.34'];
            }
        });
        Http::fake(['https://example.com*' => Http::response('healthy', 200)]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function monitor(): object
    {
        return app(MonitorManager::class)->primary($this->productionSite());
    }

    private function state(object $m): object
    {
        return DB::table('monitoring_states')->where('monitor_id', $m->id)->first();
    }

    private function probeResult(bool $up = true): array
    {
        return ['up' => $up, 'response_ms' => 120, 'http_status' => $up ? 200 : 503, 'error_kind' => $up ? null : 'http', 'certificate' => null];
    }

    private function tick(object $m, bool|array $up = true): void
    {
        $s = $this->state($m);
        CarbonImmutable::setTestNow(MonitoringTime::parse($s->next_due_at)->max(MonitoringTime::now()));
        $runner = app(MonitorRunner::class);
        $c = $runner->claim($m->id);
        $this->assertNotNull($c);
        $this->assertTrue($runner->commit($c, is_array($up) ? $up : $this->probeResult($up)));
    }

    public function test_1000_healthy_probes_have_compressed_storage_and_no_raw_stream(): void
    {
        $m = $this->monitor();
        for ($i = 0; $i < 1000; $i++) {
            $this->tick($m);
        }
        $this->assertSame(1, DB::table('monitoring_states')->count());
        $this->assertLessThanOrEqual(2, DB::table('monitoring_spans')->count());
        $this->assertLessThanOrEqual(5, DB::table('monitoring_rollups')->count());
        $this->assertSame(1000, (int) DB::table('monitoring_rollups')->sum('sample_count'));
        $this->assertSame(0, DB::table('monitoring_diagnostics')->count());
        $this->assertSame(0, DB::table('monitoring_events')->count());
        $this->assertSame(0, DB::table('monitoring_incidents')->count());
        $this->assertFalse(Schema::hasTable('monitoring_checks'));
        foreach (DB::table('monitoring_rollups')->get() as $r) {
            $this->assertSame((int) $r->expected_us, $r->up_us + $r->down_us + $r->unknown_us + $r->planned_us);
        }
    }

    public function test_confirmation_repeated_failures_recovery_and_unknown_accounting(): void
    {
        $m = $this->monitor();
        $this->tick($m, false);
        $first = $this->state($m)->first_failed_at;
        $this->assertSame('unknown', $this->state($m)->availability);
        $this->assertSame('confirming_failure', $this->state($m)->phase);
        $this->assertSame(0, DB::table('monitoring_events')->count());
        $delay = MonitoringTime::now()->diffInSeconds(MonitoringTime::parse($this->state($m)->next_due_at));
        $this->assertGreaterThanOrEqual(60, $delay);
        $this->assertLessThanOrEqual(75, $delay);
        for ($i = 0; $i < 100; $i++) {
            $this->tick($m, false);
        }
        $this->assertSame(1, DB::table('monitoring_incidents')->count());
        $this->assertSame(1, DB::table('monitoring_events')->count());
        $this->assertLessThan(20, DB::table('monitoring_diagnostics')->count());
        $incident = DB::table('monitoring_incidents')->first();
        $this->assertSame($first, $incident->started_at);
        $this->assertTrue(MonitoringTime::parse($incident->detected_at)->gt(MonitoringTime::parse($first)));
        $this->tick($m);
        $this->assertSame('up', $this->state($m)->availability);
        $this->assertDatabaseHas('monitoring_incidents', ['id' => $incident->id, 'close_reason' => 'recovered']);
        $this->assertSame(2, DB::table('monitoring_events')->count());
    }

    public function test_migration_moves_partner_and_retires_tcp_without_removing_history(): void
    {
        $site = $this->productionSite();
        $production = $site->status_id;
        $partner = DB::table('statuses')->insertGetId(['code' => 'partner', 'name' => 'Partner']);
        $blocked = DB::table('statuses')->insertGetId(['code' => 'blocked', 'name' => 'Blocked']);
        $other = $this->site(['status_id' => $blocked]);
        $deleted = $this->site(['status_id' => $partner]);
        $deleted->delete();
        DB::table('sites')->where('id', $site->id)->update(['status_id' => $partner]);
        $before = (array) DB::table('sites')->find($site->id);
        $at = MonitoringTime::now();
        $tcp = DB::table('monitoring_monitors')->insertGetId([
            'site_id' => $site->id, 'name' => 'Old service', 'enabled' => true, 'type' => 'tcp',
            'config' => '{"hostname":"example.com","port":443}', 'activated_at' => MonitoringTime::store($at),
        ]);
        app(MonitorManager::class)->initializeState($tcp, true, $at);
        DB::table('monitoring_diagnostics')->insert([
            'monitor_id' => $tcp, 'kind' => 'failed', 'day' => $at->toDateString(),
            'recorded_at' => MonitoringTime::store($at), 'expires_at' => MonitoringTime::store($at->addDay()), 'evidence' => '{"error_kind":"connect"}',
        ]);
        $migration = require database_path('migrations/2026_12_08_000001_update_sites_monitoring_eligibility.php');
        $migration->up();
        $migration->up();
        $this->assertSame(array_replace($before, ['status_id' => $production]), (array) DB::table('sites')->find($site->id));
        $this->assertDatabaseHas('sites', ['id' => $deleted->id, 'status_id' => $production]);
        $this->assertDatabaseHas('sites', ['id' => $other->id, 'status_id' => $blocked]);
        $this->assertDatabaseMissing('statuses', ['code' => 'partner']);
        $this->assertDatabaseHas('monitoring_monitors', ['id' => $tcp, 'enabled' => false, 'type' => 'tcp']);
        $this->assertDatabaseHas('monitoring_diagnostics', ['monitor_id' => $tcp, 'kind' => 'failed']);
        $this->assertNull(app(MonitorRunner::class)->claim($tcp));
        $this->assertFalse(app(MonitorRunner::class)->manual($tcp)['persisted']);
        Http::assertNothingSent();
        $this->actingAs($this->portalUser())->get('/portal/monitoring')->assertOk()->assertDontSee('Old service');
        $this->get('/portal/monitoring/monitors/'.$tcp)->assertOk()->assertSee('Old service')->assertDontSee('#settings');
        $this->post('/portal/monitoring/monitors', ['site_id' => $site->id, 'type' => 'tcp', 'enabled' => 1, 'name' => 'Retired'])->assertSessionHasErrors('type');
    }

    public function test_site_eligibility_fences_checks_and_closes_without_recovery(): void
    {
        $site = $this->productionSite(['environment' => 'dev', 'remote_control_enabled' => true]);
        $primary = app(MonitorManager::class)->primary($site);
        $secondary = app(MonitorManager::class)->create($site->id, ['name' => 'Extra HTTP', 'type' => 'http', 'enabled' => true, 'config' => []]);
        $this->tick($primary, false);
        $this->tick($primary, false);
        $runner = app(MonitorRunner::class);
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($primary)->next_due_at));
        $claim = $runner->claim($primary->id);
        $changes = app(SiteMetadataService::class);
        $changes->update($site, ['status_id' => null]);
        $this->assertNull($this->state($secondary)->period_id);
        $this->assertSame('site_ineligible', $runner->probe($claim['monitor'], $claim['effective'])['error_kind']);
        $this->assertFalse($runner->commit($claim, $this->probeResult()));
        $this->assertSame(0, $runner->run());
        Http::assertNothingSent();
        $this->assertDatabaseHas('monitoring_incidents', ['monitor_id' => $primary->id, 'close_reason' => 'site_ineligible', 'recovered_at' => null]);
        $this->assertSame(['monitor_down'], DB::table('monitoring_events')->pluck('type')->all());
        $this->actingAs($this->portalUser())->get('/portal/monitoring')->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['total'] === 0)
            ->assertViewHas('siteRows', fn ($rows) => $rows->total() === 0);
        $this->get('/portal/sites')->assertOk()->assertSee($site->name);
        $changes->update($site, ['status_id' => $site->status_id, 'monitoring_enabled' => false]);
        $this->assertNull($this->state($secondary)->next_due_at);
        $changes->update($site, ['monitoring_enabled' => true]);
        $this->assertNotNull($this->state($secondary)->next_due_at);
        $this->assertSame('unknown', $this->state($primary)->availability);
        $this->assertNull($this->state($primary)->last_observed_at);
    }

    public function test_http_content_and_redirect_diagnostics_use_the_bounded_response(): void
    {
        $cases = [
            'healthy' => ['<h1>Website</h1><p>Cloudflare maintenance and error reference</p>', null],
            'spa' => ['<div id="app"></div><script type="module" src="/app.js"></script>', null],
            'blank' => ['<html><head><title>Site</title></head><body> &nbsp; <!-- empty --> </body></html>', 'empty_content'],
            'empty' => [" \r\n", 'empty_response'],
            'fatal' => ['<br /><b>Fatal error</b>: Uncaught Error in index.php on line 5', 'application_error'],
            'database' => ['<h1>Error establishing a database connection</h1>', 'database_error'],
            'hosting' => ['<title>Account Suspended</title>', 'hosting_suspended'],
            'origin' => ['<div id="cf-error-details"><h1>Web server is down</h1></div>', 'cloudflare_error'],
        ];
        $responses = [];
        foreach ($cases as $path => [$html]) {
            $responses['https://probe.example/'.$path] = Http::response($html);
        }
        Http::fake($responses + [
            'http://probe.example/start*' => Http::response('', 301, ['Location' => 'https://www.probe.example/uk?token=hidden']),
            'https://www.probe.example/uk*' => Http::response('<h1>Website</h1>'),
            'https://probe.example/a' => Http::response('', 302, ['Location' => '/b']),
            'https://probe.example/b' => Http::response('', 302, ['Location' => '/a']),
            'https://probe.example/hop/*' => fn ($r) => Http::response('', 302, ['Location' => '/hop/'.((int) basename($r->url()) + 1)]),
            'https://probe.example/foreign' => Http::response('', 302, ['Location' => 'https://brand.example/']),
            'https://brand.example/' => Http::response('<h1>Brand site</h1>'),
        ]);
        $probe = app(\App\Modules\Monitoring\Services\HttpProbe::class);
        foreach ($cases as $path => [, $reason]) {
            $result = $probe->run('https://probe.example/'.$path, [], 6);
            $this->assertSame([$reason === null, $reason, 200], [$result['up'], $result['error_kind'], $result['http_status']], $path);
        }
        $redirect = $probe->run('http://probe.example/start?secret=1', [], 6);
        $this->assertTrue($redirect['up']);
        $this->assertSame('https://www.probe.example/', $redirect['http_context']['final_url']);
        $this->assertSame(1, $redirect['http_context']['redirect_count']);
        $this->assertStringNotContainsString('hidden', json_encode($redirect));
        $this->assertSame('redirect_loop', $probe->run('https://probe.example/a', [], 6)['error_kind']);
        $this->assertSame('too_many_redirects', $probe->run('https://probe.example/hop/0', [], 6)['error_kind']);
        $external = $probe->run('https://probe.example/foreign', [], 6);
        $this->assertSame([true, 'unexpected_redirect'], [$external['unknown'], $external['error_kind']]);
        $this->assertTrue($probe->run('https://probe.example/foreign', ['content' => 'Brand site'], 6)['up']);
    }

    public function test_http_response_inspector_requires_both_s3d_shell_markers(): void
    {
        $container = '<div id="js-s3d__wrapper"></div>';
        $module = '<script type="module" src="/build/assets/s3d/scripts/index-app.js?v=1"></script>';
        $inspector = app(\App\Modules\Monitoring\Services\HttpResponseInspector::class);

        foreach ([
            '3D shell' => [$container.$module, [], [null, false]],
            'empty HTML' => ['<!-- empty -->', [], ['empty_content', false]],
            'container without module' => [$container, [], ['empty_content', false]],
            'module without container' => [$module, [], ['empty_content', false]],
            'filename only in query' => [$container.'<script type="module" src="/other.js?name=index-app.js"></script>', [], ['empty_content', false]],
            'hosting error takes priority' => ['<h1>Account Suspended</h1>'.$container.$module, [], ['hosting_suspended', false]],
            'Cloudflare challenge takes priority' => [$container.$module, ['cf-mitigated' => 'challenge'], ['cloudflare_challenge', true]],
        ] as $case => [$body, $headers, $expected]) {
            $response = new \Illuminate\Http\Client\Response(new \GuzzleHttp\Psr7\Response(200, $headers, '<html><body>'.$body.'</body></html>'));
            $this->assertSame($expected, $inspector->inspect($response, [], false), $case);
        }
    }

    public function test_inconclusive_http_breaks_confirmation_and_changed_cause_is_reported_once(): void
    {
        $m = $this->monitor();
        Http::fake([
            'https://evidence.example/challenge' => Http::response('<title>Just a moment</title>', 403, ['cf-mitigated' => 'challenge']),
            'https://evidence.example/database' => Http::response('<h1>Error establishing a database connection</h1>', 200),
            'https://evidence.example/hosting' => Http::response('<title>Account Suspended</title>', 200),
        ]);
        $probe = app(\App\Modules\Monitoring\Services\HttpProbe::class);
        $database = $probe->run('https://evidence.example/database', [], 6);
        $challenge = $probe->run('https://evidence.example/challenge', [], 6);
        $hosting = $probe->run('https://evidence.example/hosting', [], 6);
        $this->tick($m, $database);
        $this->tick($m, $challenge);
        $this->assertSame(['unknown', 'cloudflare_challenge'], [$this->state($m)->availability, $this->state($m)->error_kind]);
        $this->tick($m, $database);
        $this->assertSame(0, DB::table('monitoring_incidents')->count());
        $this->tick($m, $database);
        $this->tick($m, $hosting);
        $this->assertSame(1, DB::table('monitoring_events')->count());
        $this->tick($m, $hosting);
        $this->tick($m, $hosting);
        $this->tick($m);
        $this->assertSame(1, DB::table('monitoring_incidents')->count());
        $this->assertSame(['monitor_down', 'monitor_reason_changed', 'monitor_recovered'], DB::table('monitoring_events')->orderBy('id')->pluck('type')->all());
        $change = DB::table('monitoring_events')->where('type', 'monitor_reason_changed')->first();
        $this->assertStringContainsString(__('portal.monitoring.causes.hosting_suspended'), app(MonitorEvents::class)->message($change));
        $this->assertStringContainsString('HTTP 200', app(MonitorEvents::class)->message($change));
    }

    public function test_manual_check_is_isolated_and_bounded(): void
    {
        $m = $this->monitor();
        $before = $this->state($m);
        $r = app(MonitorRunner::class)->manual($m->id);
        $this->assertTrue($r['up']);
        $this->assertTrue($r['persisted']);
        $after = $this->state($m);
        unset($before->manual_day, $before->manual_attempts, $after->manual_day, $after->manual_attempts);
        $this->assertEquals($before, $after);
        $this->assertSame(0, DB::table('monitoring_rollups')->count());
        $this->assertSame(0, DB::table('monitoring_events')->count());
        for ($i = 1; $i < 20; $i++) {
            CarbonImmutable::setTestNow(MonitoringTime::now()->addSecond());
            $this->assertTrue(app(MonitorRunner::class)->manual($m->id)['up']);
        }
        $this->expectException(\RuntimeException::class);
        app(MonitorRunner::class)->manual($m->id);
    }

    public function test_http_admission_is_global_and_checks_every_pinned_hop(): void
    {
        config(['monitoring.http.concurrency' => 2, 'monitoring.http.endpoint_concurrency' => 1]);
        $gate = app(HttpAdmission::class);
        $one = $gate->acquire(1);
        $two = $gate->acquire(2);
        $this->assertDeferred('monitor_busy', fn () => $gate->acquire(1));
        $this->assertDeferred('global_limit', fn () => $gate->acquire(3));

        $a = ['host' => 'a.example', 'ip' => '93.184.216.34', 'port' => 443];
        $b = ['host' => 'b.example', 'ip' => '93.184.216.34', 'port' => 443];
        $gate->startHop($one, $a, 'https://a.example/start');
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSecond());
        $this->assertDeferred('hostname_limit', fn () => $gate->startHop($two, $a, 'https://a.example/another'));
        $this->assertDeferred('endpoint_limit', fn () => $gate->startHop($two, $b, 'https://b.example/'));
        $gate->finishHop($one, $a, 'https://a.example/start', MonitoringTime::now()->addHour(), 'retry_after');
        $gate->startHop($two, $b, 'https://b.example/');
        $gate->release(2, $two);
        $this->assertDeferred('retry_after', fn () => $gate->startHop($one, $a, 'https://a.example/redirect'));
        // Short endpoint pacing survives a release and is shared across hostnames.
        $this->assertDeferred('endpoint_limit', fn () => $gate->startHop($one, ['host' => 'cdn.example'] + $b, 'https://cdn.example/'));
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSecond());
        $gate->startHop($one, ['host' => 'cdn.example'] + $b, 'https://cdn.example/');
        $gate->release(1, $one);
        $gate->prune();
        $this->assertSame(0, DB::table('monitoring_http_leases')->count());
        $this->assertDatabaseHas('monitoring_http_limits', ['reason' => 'retry_after']);
    }

    public function test_manual_and_automatic_probe_exclude_each_other_without_changing_availability(): void
    {
        $m = $this->monitor();
        $runner = app(MonitorRunner::class);
        $admission = app(HttpAdmission::class);
        $lease = $admission->acquire($m->id);
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->next_due_at)->min(MonitoringTime::now()->addSecond()));
        DB::table('monitoring_states')->where('monitor_id', $m->id)->update(['next_due_at' => MonitoringTime::store(MonitoringTime::now())]);
        $this->assertSame('monitor_busy', $runner->manual($m->id)['deferred']['reason']);
        $this->assertSame(0, $runner->run(10, null, $metrics));
        $this->assertSame(1, $metrics['deferred']);
        $this->assertSame(2, $metrics['shared_denials_total']);
        $state = $this->state($m);
        $this->assertNull($state->last_observed_at);
        $this->assertSame(0, (int) $state->failures);
        $this->assertSame(0, (int) $state->manual_attempts);
        $this->assertNull($state->claim_token);
        Http::assertNothingSent();

        $admission->release($m->id, $lease);
        CarbonImmutable::setTestNow(MonitoringTime::parse($state->http_deferred_until));
        $this->assertSame(1, $runner->run(10, null, $metrics));
        $this->assertSame('up', $this->state($m)->availability);
        $this->assertNull($this->state($m)->http_deferred_until);
    }

    public function test_retry_after_on_redirect_destination_preserves_confirmation_and_other_cdn_sites(): void
    {
        $m = app(MonitorManager::class)->primary($this->productionSite(['url' => 'https://retry.example/start']));
        $other = app(MonitorManager::class)->primary($this->productionSite(['url' => 'https://other.example/']));
        Http::fake([
            'https://retry.example/start' => Http::response('', 302, ['Location' => 'https://rate.example/wait?secret=redact']),
            'https://rate.example/*' => Http::sequence()->push('Busy', 429, ['Retry-After' => '900'])->push('Busy', 503),
            'https://other.example/*' => Http::response('healthy', 200),
        ]);
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->next_due_at));
        $runner = app(MonitorRunner::class);
        $claim = $runner->claim($m->id);
        $first = $runner->probe($m, $claim['effective'], source: $claim['source']);
        $this->assertSame('rate_limited', $first['http_context']['network_detail']);
        $this->assertSame(1, $first['http_context']['redirect_count']);
        $this->assertStringNotContainsString('secret', json_encode(MonitorRunner::evidence($first)));
        $this->assertTrue($runner->commit($claim, $first));
        $this->assertSame('unknown', $this->state($m)->availability);
        $this->assertSame('retry_after', $this->state($m)->http_defer_reason);

        CarbonImmutable::setTestNow(MonitoringTime::now()->addSecond());
        $this->assertSame('retry_after', $runner->manual($m->id)['deferred']['reason']);
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSecond());
        $this->assertTrue($runner->manual($other->id)['up']);
        $this->assertSame(0, DB::table('monitoring_incidents')->count());
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->next_due_at));
        $this->assertNull($runner->claim($m->id));
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->http_deferred_until));
        $claim = $runner->claim($m->id);
        $confirm = $runner->probe($m, $claim['effective'], source: $claim['source']);
        $this->assertSame('confirmation', $confirm['http_context']['source']);
        $this->assertTrue($runner->commit($claim, $confirm));
        $this->assertSame('down', $this->state($m)->availability);
        $this->assertSame(1, DB::table('monitoring_events')->where('type', 'monitor_down')->count());
        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent', HttpProbe::USER_AGENT));
    }

    public function test_retry_after_formats_bounded_delay_and_http_forbidden_detail(): void
    {
        $now = MonitoringTime::now();
        $this->assertEquals($now->addSeconds(7), HttpProbeDiagnostics::retryUntil('7', $now));
        $this->assertEquals($now->addMinute(), HttpProbeDiagnostics::retryUntil('Mon, 05 Oct 2026 10:01:00 GMT', $now));
        $this->assertEquals($now->addMinute(), HttpProbeDiagnostics::retryUntil('Mon Oct  5 10:01:00 2026', $now));
        $this->assertEquals($now, HttpProbeDiagnostics::retryUntil('Sun, 04 Oct 2026 10:01:00 GMT', $now));
        $this->assertEquals($now->addDay(), HttpProbeDiagnostics::retryUntil('999999999999999999999999999999999', $now));
        $this->assertNull(HttpProbeDiagnostics::retryUntil('tomorrow', $now));
        $this->assertNull(HttpProbeDiagnostics::retryUntil("12\000test", $now));
        Http::fake([
            'https://forbidden.example/*' => Http::response('Denied', 403),
            'https://fallback.example/*' => Http::response('Busy', 429, ['Retry-After' => 'invalid']),
        ]);
        $probe = app(HttpProbe::class);
        $result = $probe->run('https://forbidden.example/', [], 6);
        $this->assertSame('http', $result['error_kind']);
        $this->assertSame('http_forbidden', $result['http_context']['network_detail']);
        $this->assertSame('rate_limit_backoff', $probe->run('https://fallback.example/', [], 6)['retry_reason']);
    }

    public function test_http_diagnostics_separate_transport_phases_and_connect_timeout(): void
    {
        config(['monitoring.http.connect_timeout' => 8]);
        $cases = [
            'connect' => [28, [], 'Operation timed out', 'connection_timeout', 'connection_timeout'],
            'handshake' => [28, ['connect_time' => .12], 'Operation timed out', 'response_timeout', 'tls_handshake_timeout'],
            'response' => [28, ['connect_time' => .12, 'appconnect_time' => .2], 'Operation timed out', 'response_timeout', 'response_timeout'],
            'tls' => [60, ['connect_time' => .12], 'certificate verify failed', 'tls', 'tls'],
            'refused' => [7, [], 'Connection refused', 'connection', 'connection_refused'],
            'route' => [7, [], 'Network is unreachable', 'connection', 'network_unreachable'],
            'dns' => [6, [], 'Could not resolve host', 'dns', 'dns'],
        ];
        Http::fake(['https://transport.example/*' => function ($request, $options) use ($cases) {
            [$errno, $stats, $message] = $cases[basename($request->url())];
            $this->assertGreaterThan(6, $options['connect_timeout']);
            $this->assertLessThanOrEqual(8, $options['connect_timeout']);
            $this->assertLessThanOrEqual($options['timeout'], $options['connect_timeout']);
            ($options['on_stats'])(new \GuzzleHttp\TransferStats($request->toPsrRequest(), null, .5, $errno, $stats + ['total_time' => .5]));
            throw new \RuntimeException('cURL error '.$errno.': '.$message);
        }]);
        foreach ($cases as $path => [$errno, , , $kind, $detail]) {
            $result = app(HttpProbe::class)->run('https://transport.example/'.$path, [], 10);
            $this->assertSame($kind, $result['error_kind']);
            $this->assertSame($detail, $result['http_context']['network_detail']);
            $hop = $result['http_context']['network'][0];
            $this->assertSame($errno, $hop['curl_errno']);
            $this->assertSame('IPv4', $hop['ip_version']);
            $this->assertSame('93.184.216.34', $hop['selected_ip']);
            $this->assertArrayHasKey('dns_ms', $hop);
        }
    }

    public function test_public_monitoring_info_is_bilingual_and_only_displays_a_valid_contact_email(): void
    {
        config(['monitoring.info_contact' => null]);
        $this->get('/monitoring-info')->assertOk()
            ->assertSee('lang="uk"', false)->assertSee('name="robots" content="noindex"', false)
            ->assertSee('Smarto Monitoring')->assertSee('Smarto Agency')->assertSee('послуг технічної підтримки')
            ->assertSee('HTTP/HTTPS')->assertSee(HttpProbe::USER_AGENT)
            ->assertSee('href="/monitoring-info?lang=en"', false)->assertDontSee('id="contact-title"', false)
            ->assertDontSee('/portal/', false);
        $this->assertGuest();

        config(['monitoring.info_contact' => 'https://support.example/monitoring']);
        $this->get('/monitoring-info?lang=invalid')->assertOk()
            ->assertSee('lang="uk"', false)->assertDontSee('id="contact-title"', false)->assertDontSee('support.example');

        config(['monitoring.info_contact' => 'noc+monitoring@example.test']);
        $this->get('/monitoring-info?lang=en')->assertOk()
            ->assertSee('lang="en"', false)->assertSee('name="robots" content="noindex"', false)
            ->assertSee('technical support services')->assertSee('Technical enquiries')
            ->assertSee('href="/monitoring-info"', false)
            ->assertSee('mailto:noc%2Bmonitoring@example.test')->assertSee('noc+monitoring@example.test');
        $this->get('/monitoring-info?lang=uk')->assertOk()
            ->assertSee('Технічні звернення')->assertSee('mailto:noc%2Bmonitoring@example.test');
    }

    public function test_manual_report_is_available_from_monitoring_and_site_cards(): void
    {
        $m = $this->monitor();
        $path = '/portal/monitoring/monitors/'.$m->id;
        $this->actingAs($this->portalUser('admin'))->from($path)->post($path.'/check')
            ->assertRedirect($path)->assertSessionHas('monitoringManualEvidence.http_context.source', 'manual');
        $this->get($path)->assertOk()->assertSee('data-secret-copy="#monitoring-manual-report"', false);
        $sitePath = '/portal/sites/'.$m->site_id;
        $this->from($sitePath)->post($sitePath.'/check')->assertRedirect($sitePath)
            ->assertSessionHas('monitoringManualEvidence.http_context.deferral.reason', 'hostname_limit');
        $this->get($sitePath)->assertOk()->assertSee('data-secret-copy="#monitoring-manual-report"', false);

        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->next_due_at)->max(MonitoringTime::now()->addSecond()));
        $this->artisan('monitoring:run')->assertSuccessful();
        $this->assertSame(1, json_decode(DB::table('monitoring_runs')->value('http_metrics'), true)['completed']);
        $this->get('/portal/monitoring')->assertOk()->assertSee('p95');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fleetSizes')]
    public function test_synthetic_fleet_respects_batch_and_skips_backlog_during_outage(int $size): void
    {
        config(['monitoring.http.hostname_gap_ms' => 0, 'monitoring.http.endpoint_gap_ms' => 0]);
        $now = MonitoringTime::now();
        for ($i = 0; $i < $size; $i++) {
            $site = $this->productionSite(['name' => 'Fleet '.$i, 'url' => 'https://fleet-'.$i.'.example/']);
            app(MonitorManager::class)->primary($site);
        }
        DB::table('monitoring_states')->update(['next_due_at' => MonitoringTime::store($now->subHour())]);
        Http::fake(['https://fleet-*.example/*' => Http::response('Busy', 503)]);
        $runner = app(MonitorRunner::class);
        $this->assertSame(100, $runner->run(100, null, $metrics));
        $this->assertSame($size, $metrics['scheduled']);
        $this->assertSame($size, $metrics['overdue']);
        $this->assertSame(3600, $metrics['due_lag_seconds']);
        $this->assertSame(100, $metrics['http_requests']);
        $this->assertSame(100, DB::table('monitoring_states')->where('phase', 'confirming_failure')->count());
        $this->assertSame(0, DB::table('monitoring_incidents')->count());
        $this->assertSame(0, DB::table('monitoring_http_leases')->count());
        $this->assertSame($size - 100, DB::table('monitoring_states')->where('next_due_at', '<=', MonitoringTime::store($now))->count());
        for ($remaining = $size - 100; $remaining > 0; $remaining -= 100) {
            $this->assertSame(100, $runner->run(100, null, $metrics));
            $this->assertSame($remaining, $metrics['scheduled']);
        }
        $this->assertSame(0, $runner->run(100));
        $this->assertSame($size, DB::table('monitoring_states')->where('phase', 'confirming_failure')->count());
        $this->assertSame($size, DB::table('monitoring_states')->where('dispatch_sequence', 1)->count());
        $this->assertGreaterThan(1, DB::table('monitoring_states')->distinct()->count('next_due_at'));
    }

    public static function fleetSizes(): array
    {
        return [[300], [500], [1000]];
    }

    private function assertDeferred(string $reason, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Expected a deferred probe.');
        } catch (HttpProbeDeferred $e) {
            $this->assertSame($reason, $e->reason);
            $this->assertTrue($e->until->gt(MonitoringTime::now()));
        }
    }

    public function test_claim_fencing_consumption_revision_and_expired_lease(): void
    {
        $m = $this->monitor();
        DB::table('monitoring_states')->where('monitor_id', $m->id)->update(['next_due_at' => MonitoringTime::store(MonitoringTime::now())]);
        $r = app(MonitorRunner::class);
        $old = $r->claim($m->id);
        $this->assertNull($r->claim($m->id));
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(121));
        $new = $r->claim($m->id);
        $this->assertFalse($r->commit($old, $this->probeResult()));
        $this->assertTrue($r->commit($new, $this->probeResult()));
        $this->assertFalse($r->commit($new, $this->probeResult()));
        CarbonImmutable::setTestNow(MonitoringTime::parse($this->state($m)->next_due_at));
        $c = $r->claim($m->id);
        app(MonitorManager::class)->reset($m->id, 'configuration_changed');
        $this->assertFalse($r->commit($c, $this->probeResult()));
    }

    public function test_freshness_gaps_are_unknown_and_backlog_skips_catchup_slots(): void
    {
        $m = $this->monitor();
        $this->tick($m);
        $observed = MonitoringTime::now();
        CarbonImmutable::setTestNow($observed->addSeconds(1800));
        $this->assertSame('unknown', MonitorHistory::availability($this->state($m)));
        $this->tick($m);
        $this->assertGreaterThanOrEqual(1200 * 1000000, DB::table('monitoring_rollups')->sum('unknown_us'));
        $this->assertTrue(MonitoringTime::parse($this->state($m)->next_due_at)->gt(MonitoringTime::now()));
    }

    public function test_global_custom_interval_phasing_and_heartbeat_independence(): void
    {
        $m = $this->monitor();
        $custom = app(MonitorManager::class)->create($m->site_id, ['name' => 'Health', 'type' => 'http', 'enabled' => true, 'custom_interval_seconds' => 600, 'config' => ['url' => 'https://example.com/health']]);
        $hb = app(MonitorManager::class)->create($m->site_id, ['name' => 'Backup', 'type' => 'heartbeat', 'enabled' => true, 'config' => ['expected_interval_seconds' => 86400, 'grace_seconds' => 300]]);
        $deadline = $this->state($hb)->deadline_at;
        $this->assertNull($m->custom_interval_seconds);
        $this->assertLessThan(300, MonitoringTime::now()->diffInSeconds(MonitoringTime::parse($this->state($m)->next_due_at)));
        $data = MonitoringSettings::DEFAULTS;
        $data['default_check_interval_seconds'] = 900;
        app(MonitoringSettings::class)->update($data);
        $this->assertSame(900, app(MonitoringSettings::class)->effective($m)['interval']);
        $this->assertSame(600, app(MonitoringSettings::class)->effective($custom)['interval']);
        $this->assertSame($deadline, $this->state($hb)->deadline_at);
    }

    public function test_kyiv_new_york_dst_and_php_timezone_contract(): void
    {
        $old = date_default_timezone_get();
        date_default_timezone_set('America/Los_Angeles');
        try {
            $utc = MonitoringTime::store(CarbonImmutable::parse('2026-10-05 23:20', 'Europe/Kyiv'));
            $this->assertSame('2026-10-05 20:20:00.000000', $utc);
            $this->assertSame('05.10.2026 23:20:00', MonitoringTime::display($utc));
            $this->assertSame('05.10.2026 16:20:00', MonitoringTime::display($utc, 'America/New_York'));
            foreach (['2026-03-29' => 82800, '2026-10-25' => 90000] as $day => $seconds) {
                $a = CarbonImmutable::parse($day, 'Europe/Kyiv');
                $parts = [];
                app(MonitorHistory::class)->split($a->utc(), $a->addDay()->utc(), function ($d, $us) use (&$parts) {
                    $parts[$d] = $us;
                });
                $this->assertSame([$day => $seconds * 1000000], $parts);
            }
            $user = $this->portalUser();
            $this->actingAs($user)->get('/portal/monitoring')->assertOk();
            $this->artisan('monitoring:run')->assertSuccessful();
            $this->assertSame('2026-10-05 10:00:00.000000', DB::table('monitoring_runs')->latest('id')->value('started_at'));
        } finally {
            date_default_timezone_set($old);
        }
    }

    public function test_heartbeat_initial_miss_ping_duplicate_rotation_revoke_and_observer_gap(): void
    {
        $site = $this->productionSite();
        $h = app(MonitorHeartbeat::class);
        $m = app(MonitorManager::class)->create($site->id, ['name' => 'DB backup', 'type' => 'heartbeat', 'enabled' => true, 'config' => ['expected_interval_seconds' => 600, 'grace_seconds' => 60]]);
        $this->assertSame('unknown', $this->state($m)->availability);
        $token = $h->rotate($m->id);
        $stored = DB::table('monitoring_heartbeat_credentials')->first();
        $this->assertStringNotContainsString($token, json_encode($stored));
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(661));
        $h->evaluate();
        $this->assertSame('down', $this->state($m)->availability);
        $h->evaluate();
        $this->assertSame(1, DB::table('monitoring_incidents')->count());
        $this->assertTrue($h->accept($token, 'job-1'));
        $this->assertSame('up', $this->state($m)->availability);
        $deadline = $this->state($m)->deadline_at;
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(30));
        $this->assertTrue($h->accept($token, 'job-1'));
        $this->assertSame($deadline, $this->state($m)->deadline_at);
        $this->assertNull($this->state($m)->response_ms);
        $new = $h->rotate($m->id, 60);
        $this->assertTrue($h->accept($token));
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(61));
        $this->assertFalse($h->accept($token));
        $this->assertTrue($h->accept($new));
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(800));
        $h->evaluate();
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(121));
        $this->assertSame('unknown', MonitorHistory::availability($this->state($m)));
        $h->revoke($m->id);
        $this->assertFalse($h->accept($new));
        $this->assertSame(0, DB::table('monitoring_diagnostics')->count());
    }

    public function test_heartbeat_https_post_endpoint_and_body_timestamp_is_not_authoritative(): void
    {
        $site = $this->productionSite();
        $m = app(MonitorManager::class)->create($site->id, ['name' => 'Job', 'type' => 'heartbeat', 'enabled' => true, 'config' => ['expected_interval_seconds' => 600, 'grace_seconds' => 60]]);
        $token = app(MonitorHeartbeat::class)->rotate($m->id);
        $this->postJson('/api/monitoring/heartbeat', [], ['Authorization' => 'Bearer '.$token])->assertStatus(400);
        $this->postJson('https://localhost/api/monitoring/heartbeat', ['job_run_id' => 'j', 'timestamp' => '2001-01-01'], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertSame(MonitoringTime::store(MonitoringTime::now()), $this->state($m)->last_ping_at);
        $this->get('/api/monitoring/heartbeat')->assertStatus(405);
    }

    public function test_ssl_warning_critical_immediate_critical_renewal_and_temporary_error(): void
    {
        $m = $this->monitor();
        $s = $this->state($m);
        $ssl = app(MonitorCertificates::class);
        $cert = ['target_key' => hash('sha256', 'example.com:443'), 'fingerprint' => str_repeat('a', 64), 'not_before' => MonitoringTime::store(MonitoringTime::now()->subDays(90)), 'not_after' => MonitoringTime::store(MonitoringTime::now()->addDays(13))];
        DB::transaction(fn () => $ssl->observe($m, $s, $cert, MonitoringTime::now()));
        $this->assertSame(1, DB::table('monitoring_events')->where('type', 'ssl_warning')->count());
        CarbonImmutable::setTestNow(MonitoringTime::now()->addDays(11));
        DB::transaction(fn () => $ssl->observe($m, $s, $cert, MonitoringTime::now()));
        $this->assertSame(1, DB::table('monitoring_events')->where('type', 'ssl_critical')->count());
        $ssl->observe($m, $s, null, MonitoringTime::now(), 'tls');
        $this->assertSame($cert['fingerprint'], DB::table('monitoring_certificates')->value('fingerprint'));
        $cert['fingerprint'] = str_repeat('b', 64);
        $cert['not_after'] = MonitoringTime::store(MonitoringTime::now()->addDays(90));
        DB::transaction(fn () => $ssl->observe($m, $s, $cert, MonitoringTime::now()));
        $this->assertSame(1, DB::table('monitoring_events')->where('type', 'ssl_renewed')->count());
        $other = $this->monitor();
        $cert['not_after'] = MonitoringTime::store(MonitoringTime::now()->addDays(2));
        DB::transaction(fn () => $ssl->observe($other, $this->state($other), $cert, MonitoringTime::now()));
        $this->assertSame(0, DB::table('monitoring_events')->where('monitor_id', $other->id)->where('type', 'ssl_warning')->count());
        $this->assertSame(1, DB::table('monitoring_events')->where('monitor_id', $other->id)->where('type', 'ssl_critical')->count());
    }

    public function test_recipient_modes_immutable_snapshot_retry_and_current_eligibility(): void
    {
        $u = $this->portalUser('pm', 'active', ['telegram_chat_id' => '77', 'telegram_verified_at' => now()]);
        DB::table('monitoring_default_recipients')->insert(['user_id' => $u->id]);
        $m = $this->monitor();
        $events = app(MonitorEvents::class);
        $this->assertSame([$u->id], $events->recipients($m));
        $m->recipient_mode = 'explicit';
        $this->assertSame([], $events->recipients($m));
        $m->recipient_mode = 'mute';
        $this->assertSame([], $events->recipients($m));
        $this->tick($m, false);
        $this->tick($m, false);
        $event = DB::table('monitoring_events')->first();
        DB::table('sites')->where('id', $m->site_id)->update(['name' => 'Renamed']);
        $this->assertStringContainsString('Test site', $events->message($event));
        Http::fake(['api.telegram.org/*' => Http::sequence()->push(['ok' => false, 'error_code' => 429], 429)->push(['ok' => true])]);
        $events->deliver();
        $this->assertDatabaseHas('monitoring_deliveries', ['status' => 'retry_wait', 'attempts' => 1]);
        CarbonImmutable::setTestNow(MonitoringTime::now()->addSeconds(301));
        $events->deliver();
        $this->assertDatabaseHas('monitoring_deliveries', ['status' => 'sent', 'attempts' => 2]);
        $this->tick($m);
        $u->update(['is_active' => false]);
        $events->deliver();
        $this->assertDatabaseHas('monitoring_deliveries', ['status' => 'cancelled']);
    }

    public function test_quota_exhaustion_does_not_lose_incident(): void
    {
        $m = $this->monitor();
        $at = MonitoringTime::now();
        for ($i = 0; $i < 448; $i++) {
            DB::table('monitoring_diagnostics')->insert(['monitor_id' => $m->id, 'kind' => 'manual', 'day' => $at->subDays(1)->toDateString(), 'recorded_at' => MonitoringTime::store($at), 'expires_at' => MonitoringTime::store($at->addDays(14)), 'evidence' => '{}']);
        }
        $this->tick($m, false);
        $this->tick($m, false);
        $this->assertSame(448, DB::table('monitoring_diagnostics')->count());
        $this->assertSame(1, DB::table('monitoring_incidents')->count());
        $this->assertGreaterThan(0, $this->state($m)->diagnostics_suppressed);
    }

    public function test_pause_url_revision_soft_delete_restore_and_planned_read_only(): void
    {
        $site = $this->productionSite(['remote_control_enabled' => false]);
        $m = app(MonitorManager::class)->primary($site);
        $this->tick($m, false);
        $this->tick($m, false);
        $before = $site->fresh()->only(['api_token', 'is_active', 'control_version', 'confirmed_state']);
        app(SiteMetadataService::class)->update($site, ['monitoring_enabled' => false]);
        $this->assertNull($this->state($m)->next_due_at);
        $this->assertDatabaseHas('monitoring_incidents', ['close_reason' => 'site_ineligible']);
        $this->assertSame(1, DB::table('monitoring_events')->count());
        $this->assertSame($before, $site->fresh()->only(array_keys($before)));
        app(SiteMetadataService::class)->update($site, ['monitoring_enabled' => true]);
        $this->assertSame('unknown', $this->state($m)->availability);
        DB::table('sites')->where('id', $site->id)->update(['is_active' => false, 'confirmed_state' => 'disabled', 'control_version' => 2, 'confirmed_control_version' => 2]);
        $this->tick($m);
        $this->assertSame('planned', $this->state($m)->availability);
        $this->assertSame(false, (bool) $site->fresh()->is_active);
        $site->delete();
        $this->assertNull($this->state($m)->period_id);
        $settings = MonitoringSettings::DEFAULTS;
        $settings['default_check_interval_seconds'] = 600;
        app(MonitoringSettings::class)->update($settings);
        $this->assertNull($this->state($m)->period_id);
        $site->restore();
        $this->assertSame('unknown', $this->state($m)->availability);
        $this->assertNotNull($this->state($m)->period_id);
    }

    public function test_pruning_preserves_monthly_aggregates_and_long_span_prefix(): void
    {
        $m = $this->monitor();
        $this->tick($m);
        CarbonImmutable::setTestNow(MonitoringTime::now()->addDays(100));
        app(MonitorRetention::class)->prune();
        $this->assertGreaterThan(0, DB::table('monitoring_rollups')->count());
        $this->assertGreaterThanOrEqual(MonitoringTime::now()->setTimezone('Europe/Kyiv')->startOfDay()->subDays(90)->utc(), MonitoringTime::parse(DB::table('monitoring_spans')->min('started_at')));
        DB::table('monitoring_rollups')->insert(['monitor_id' => $m->id, 'grain' => 'day', 'bucket_key' => '2020-01-01', 'expected_us' => 100, 'up_us' => 100, 'finalized' => true]);
        app(MonitorRetention::class)->prune();
        $this->assertDatabaseHas('monitoring_rollups', ['grain' => 'month', 'bucket_key' => '2020-01', 'up_us' => 100]);
        $this->assertDatabaseMissing('monitoring_rollups', ['grain' => 'day', 'bucket_key' => '2020-01-01']);
        app(MonitorRetention::class)->prune();
        $this->assertDatabaseHas('monitoring_rollups', ['grain' => 'month', 'bucket_key' => '2020-01', 'up_us' => 100]);
    }

    public function test_unchanged_site_checkbox_and_global_interval_leave_custom_observations_intact(): void
    {
        $site = $this->productionSite();
        $m = app(MonitorManager::class)->primary($site);
        $this->tick($m, false);
        $this->tick($m, false);
        $before = $this->state($m);
        app(SiteMetadataService::class)->update($site, ['name' => 'Renamed', 'monitoring_enabled' => true]);
        $this->assertEquals($before, $this->state($m));
        $custom = app(MonitorManager::class)->create($site->id, ['name' => 'Custom', 'type' => 'http', 'enabled' => true, 'custom_interval_seconds' => 600, 'config' => []]);
        $this->tick($custom);
        $before = $this->state($custom);
        $data = MonitoringSettings::DEFAULTS;
        $data['default_check_interval_seconds'] = 900;
        app(MonitoringSettings::class)->update($data);
        $this->assertEquals($before, $this->state($custom));
    }

    public function test_legacy_display_preferences_cannot_override_kyiv_or_change_calendar_or_latency_histogram(): void
    {
        $company = \App\Modules\Shared\Models\Company::create(['name' => 'Timezone']);
        $site = $this->productionSite(['company_id' => $company->id]);
        DB::table('monitoring_company_preferences')->insert(['company_id' => $company->id, 'display_timezone' => 'America/New_York']);
        $this->assertSame('Europe/Kyiv', MonitoringTime::zone($site->id));
        DB::table('monitoring_site_preferences')->insert(['site_id' => $site->id, 'display_timezone' => 'Asia/Tokyo']);
        $this->assertSame('Europe/Kyiv', MonitoringTime::zone($site->id));
        $m = app(MonitorManager::class)->primary($site);
        $this->tick($m);
        $summary = MonitorHistory::summary(app(MonitorHistory::class)->report($m->id));
        $this->assertSame(250, $summary['p95']);
        $this->assertSame(1, $summary['sample_count']);
        $this->assertSame(MonitoringTime::now()->setTimezone('Europe/Kyiv')->toDateString(), DB::table('monitoring_rollups')->value('bucket_key'));
    }

    public function test_confirmation_retry_can_exceed_short_custom_observation_freshness(): void
    {
        DB::table('monitoring_settings')->where('id', 1)->update(['failure_retry_seconds' => 300]);
        $site = $this->productionSite();
        $m = app(MonitorManager::class)->create($site->id, ['name' => 'Short cadence', 'type' => 'http', 'enabled' => true, 'custom_interval_seconds' => 60, 'config' => []]);
        $this->tick($m, false);
        $this->tick($m, false);
        $this->assertSame('down', $this->state($m)->availability);
        $this->assertSame(1, DB::table('monitoring_incidents')->count());
    }

    public function test_dns_budget_expiry_is_bounded_before_worker_dispatch(): void
    {
        $policy = new class extends \App\Modules\Monitoring\Services\MonitoringAddressPolicy
        {
            public function lookup(): array
            {
                return $this->resolve('localhost');
            }
        };
        $policy->budget(hrtime(true) / 1e9 - 1);
        $this->expectExceptionMessage('Monitoring DNS timeout');
        $policy->lookup();
    }

    public function test_http_subsecond_remaining_budget_is_not_cast_to_unlimited_timeout(): void
    {
        $policy = new class extends OutboundAddressPolicy
        {
            protected function resolve(string $host): array
            {
                usleep(1200000);

                return ['93.184.216.34'];
            }
        };
        Http::fake(['budget.example/*' => function ($request, $options) {
            $this->assertGreaterThan(0, $options['timeout']);
            $this->assertLessThan(1, $options['timeout']);

            return Http::response('OK');
        }]);
        (new \App\Modules\Shared\Http\SafeHttp($policy))->get('https://budget.example/', 2, null, true);
    }

    public function test_read_only_verification_baseline_and_credentials(): void
    {
        $this->productionSite();
        $path = storage_path('logs/v2-test-baseline-'.bin2hex(random_bytes(8)).'.json');
        try {
            $this->artisan('monitoring:verify', ['--save' => $path])->assertSuccessful();
            $this->artisan('monitoring:verify', ['--baseline' => $path])->assertSuccessful();
            $this->assertStringNotContainsString('site-test-token', file_get_contents($path));
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_ssl_markers_survive_event_delivery_prune_and_wrong_target_is_rejected(): void
    {
        $m = $this->monitor();
        $s = $this->state($m);
        $ssl = app(MonitorCertificates::class);
        $cert = ['target_key' => hash('sha256', 'other.example:443'), 'fingerprint' => str_repeat('c', 64), 'not_before' => MonitoringTime::store(MonitoringTime::now()->subDays(80)), 'not_after' => MonitoringTime::store(MonitoringTime::now()->addDays(2))];
        $ssl->observe($m, $s, $cert, MonitoringTime::now());
        $this->assertSame(0, DB::table('monitoring_certificates')->count());
        $cert['target_key'] = hash('sha256', 'example.com:443');
        $ssl->observe($m, $s, $cert, MonitoringTime::now());
        DB::table('monitoring_events')->delete();
        $ssl->observe($m, $s, $cert, MonitoringTime::now());
        $this->assertSame(0, DB::table('monitoring_events')->count());
        $this->assertTrue((bool) DB::table('monitoring_certificates')->value('critical_emitted'));
    }

    public function test_ui_settings_validation_permissions_and_monitor_creation(): void
    {
        $m = $this->monitor();
        $admin = $this->portalUser();
        $this->actingAs($admin)->get('/portal/monitoring')->assertOk();
        $this->get('/portal/monitoring/monitors/'.$m->id)->assertOk();
        $this->get('/portal/monitoring/settings')->assertOk();
        $this->get('/portal/sites/'.$m->site_id)->assertOk();
        $data = MonitoringSettings::DEFAULTS;
        $this->post('/portal/monitoring/settings', $data)->assertRedirect();
        $data['ssl_critical_days'] = 30;
        $this->post('/portal/monitoring/settings', $data)->assertSessionHasErrors('ssl_critical_days');
        $this->post('/portal/monitoring/monitors', ['site_id' => $m->site_id, 'name' => 'Health', 'type' => 'http', 'enabled' => 1, 'url' => 'https://example.com/health'])->assertRedirect();
        $this->assertSame(2, DB::table('monitoring_monitors')->count());
        $developer = $this->portalUser('developer');
        $this->actingAs($developer)->get('/portal/monitoring')->assertForbidden();
        $this->post('/portal/monitoring/settings', $data)->assertForbidden();
    }
}
