<?php

namespace Tests\Feature;

use App\Modules\Monitoring\Services\MonitorManager;
use App\Modules\Monitoring\Services\MonitoringTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class MonitoringUiPresentationTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-12 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function present(string $message, bool $scope = true): string
    {
        return view('portal.monitoring.presentation-message', ['message' => $message, 'monitoringPresentation' => $scope])->render();
    }

    private function monitoringRequest(): void
    {
        $route = (new Route('GET', 'portal/monitoring', fn () => null))->name('portal.monitoring.index');
        request()->setRouteResolver(fn () => $route);
    }

    public function test_site_list_groups_checks_and_site_overview_is_read_only(): void
    {
        $site = $this->productionSite(['name' => 'Grouped site']);
        $manager = app(MonitorManager::class);
        $manager->create($site->id, ['name' => 'Backup job', 'type' => 'heartbeat', 'enabled' => false, 'config' => ['expected_interval_seconds' => 86400, 'grace_seconds' => 300]]);
        $this->productionSite(['name' => 'Another site']);
        $this->actingAs($this->portalUser('pm'));
        $before = DB::table('monitoring_states')->orderBy('monitor_id')->get()->toJson();
        $index = $this->get('/portal/monitoring')->assertOk();
        $this->assertSame(2, $index->viewData('siteRows')->total());
        $this->assertSame(1, substr_count($index->getContent(), 'data-monitoring-site="'.$site->id.'"'));
        $this->get('/portal/monitoring?type=heartbeat&search=Backup')->assertOk()->assertViewHas('siteRows', fn ($rows) => $rows->total() === 1 && $rows->first()->monitors->count() === 2);
        $this->get('/portal/monitoring/sites/'.$site->id)->assertOk()->assertSee('Перевірки сайту')->assertSee('Backup job')
            ->assertSee('Не налаштовано')->assertSee('Немає даних')->assertSee('name="site_id" value="'.$site->id.'"', false)
            ->assertDontSee('portal.monitoring.');
        $this->assertSame($before, DB::table('monitoring_states')->orderBy('monitor_id')->get()->toJson());
        $this->assertSame(3, DB::table('monitoring_monitors')->count());
        $this->assertSame(0, DB::table('monitoring_rollups')->count());
        $this->assertSame(0, DB::table('monitoring_events')->count());
        $this->actingAs($this->portalUser('developer'))->get('/portal/monitoring/sites/'.$site->id)->assertForbidden();
    }

    public function test_site_ssl_summary_requires_current_target_and_fresh_evidence(): void
    {
        $site = $this->productionSite();
        $m = app(MonitorManager::class)->primary($site);
        $at = MonitoringTime::store(MonitoringTime::now());
        DB::table('monitoring_states')->where('monitor_id', $m->id)->update(['availability' => 'up', 'last_observed_at' => $at, 'valid_until' => MonitoringTime::store(MonitoringTime::now()->addMinutes(10))]);
        $id = DB::table('monitoring_certificates')->insertGetId(['monitor_id' => $m->id, 'target_key' => hash('sha256', 'old.example:443'), 'fingerprint' => str_repeat('a', 64),
            'not_before' => MonitoringTime::store(MonitoringTime::now()->subDay()), 'not_after' => MonitoringTime::store(MonitoringTime::now()->addDays(60)), 'verified_at' => $at]);
        $this->actingAs($this->portalUser('pm'));
        $url = '/portal/monitoring/sites/'.$site->id;
        $this->get($url)->assertOk()->assertDontSee('>Дійсний<', false);
        DB::table('monitoring_certificates')->where('id', $id)->update(['target_key' => hash('sha256', 'example.com:443')]);
        $this->get($url)->assertOk()->assertSee('Дійсний');
        DB::table('monitoring_certificates')->where('id', $id)->update(['last_error' => 'certinfo_unavailable']);
        $this->get($url)->assertOk()->assertDontSee('>Дійсний<', false);
        DB::table('monitoring_states')->where('monitor_id', $m->id)->update(['error_kind' => 'tls']);
        $this->get($url)->assertOk()->assertSee('Проблема');
        DB::table('monitoring_states')->where('monitor_id', $m->id)->update(['valid_until' => MonitoringTime::store(MonitoringTime::now()->subMinute())]);
        $this->get($url)->assertOk()->assertDontSee('>Дійсний<', false)->assertDontSee('>Проблема<', false);
    }

    public function test_known_messages_are_localized_without_reinterpreting_unknown_errors(): void
    {
        $this->assertStringContainsString('Налаштування моніторингу збережено.', $this->present('Monitoring Settings збережено.'));
        $manual = $this->present('Manual: http (quota: detail не збережено)');
        $this->assertStringContainsString('Ручна діагностика', $manual);
        $this->assertStringContainsString('Неочікуваний HTTP-код', $manual);
        $this->assertStringContainsString('Подробиці не збережено', $manual);
        $this->assertStringContainsString('<code>http</code>', $manual);
        $unknown = 'DNS worker failed <script>alert("raw")</script>';
        $html = $this->present($unknown);
        $this->assertStringContainsString('Початкове повідомлення', $html);
        $this->assertStringContainsString(e($unknown), $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString(e('Manual: UP unexpected failure'), $this->present('Manual: UP unexpected failure'));
        $this->assertStringContainsString('Credentials revoked.', $this->present('Credentials revoked.', false));
    }

    public function test_standard_laravel_errors_are_scoped_to_known_monitoring_attributes(): void
    {
        $errors = Validator::make([
            'default_timeout_seconds' => 99, 'status_codes' => [700], 'recipient_ids' => [1, 1],
        ], [
            'name' => 'required', 'default_timeout_seconds' => 'integer|between:2,10',
            'status_codes.*' => 'integer|between:100,599', 'recipient_ids.*' => 'integer|distinct',
        ])->errors();
        $original = $errors->toArray();
        $rendered = implode('', array_map(fn ($m) => $this->present($m), $errors->all()));
        $this->assertStringContainsString('Назва монітора', $rendered);
        $this->assertStringContainsString('від 2 до 10', $rendered);
        $this->assertStringContainsString('від 100 до 599', $rendered);
        $this->assertStringContainsString('елемент 1', $rendered);
        $this->assertStringContainsString('повторне значення', $rendered);
        $this->assertSame($original, $errors->toArray());
        $raw = 'The unexpected field is required.';
        $this->assertStringContainsString('Початкове повідомлення', $this->present($raw));
        $this->assertStringContainsString($raw, $this->present($raw));
        $this->assertStringContainsString('The name field is required.', $this->present('The name field is required.', false));
    }

    public function test_field_errors_resolve_bare_config_and_array_aliases_without_mutating_bag(): void
    {
        $this->monitoringRequest();
        $bag = new ViewErrorBag;
        $messages = [
            'failure_threshold' => ['The failure threshold field must be between 1 and 5.'],
            'config.failure_threshold' => ['Тип і slot незмінні. Створіть інший Monitor.'],
            'status_codes.0' => ['The status codes.0 field must be between 100 and 599.'],
            'recipient_ids.0' => ['The recipient ids.0 field has a duplicate value.'],
            'other' => ['Unexpected <b>technical</b> failure'],
        ];
        $bag->put('default', new MessageBag($messages));
        view()->share('errors', $bag);
        $html = Blade::render('<x-ui.scope message-view="portal.monitoring.ui-message"><x-ui.field-error name="failure_threshold" /><x-ui.field-error name="status_codes" /><x-ui.field-error name="recipient_ids[]" /><x-ui.validation-summary /></x-ui.scope>', ['errors' => $bag]);
        $this->assertStringContainsString('id="field-error-failure-threshold"', $html);
        $this->assertStringContainsString('від 1 до 5', $html);
        $this->assertStringContainsString(__('portal.monitoring.messages.immutable_type'), $html);
        $this->assertStringContainsString('id="field-error-status-codes"', $html);
        $this->assertStringContainsString('id="field-error-recipient-ids"', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString(e($messages['other'][0]), $html);
        $this->assertStringNotContainsString('<b>technical</b>', $html);
        $this->assertSame($messages, $bag->getBag('default')->getMessages());
    }

    public function test_heartbeat_api_validation_still_returns_original_english_message_and_keys(): void
    {
        $this->postJson('https://localhost/api/monitoring/heartbeat', ['job_run_id' => str_repeat('a', 129)])
            ->assertStatus(422)
            ->assertJsonPath('errors.job_run_id.0', 'The job run id field must not be greater than 128 characters.');
        $this->assertSame('uk', config('app.locale'));
        $this->assertFileDoesNotExist(lang_path('uk/validation.php'));
    }

    public function test_portal_validation_and_flash_are_translated_without_rewriting_session_messages(): void
    {
        $site = $this->productionSite();
        $this->actingAs($this->portalUser('pm'))->from('/portal/monitoring')->post('/portal/monitoring/monitors', [
            'site_id' => $site->id, 'type' => 'http', 'enabled' => 1, 'name' => '',
        ])->assertRedirect('/portal/monitoring')->assertSessionHasErrors('name');
        $this->assertSame('The name field is required.', session('errors')->getBag('default')->first('name'));
        $this->get('/portal/monitoring')->assertOk()->assertSee('Перевірте введені дані')
            ->assertSee('Назва монітора')->assertSee('field-error-name', false);
        $unknown = 'Unexpected DNS worker failure <script>alert(2)</script>';
        $this->withSession(['warning' => $unknown])->get('/portal/monitoring')->assertOk()
            ->assertSee('Початкове повідомлення')->assertSee($unknown)->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_ukrainian_monitoring_keeps_paused_and_planned_distinct_and_null_statistics_unknown(): void
    {
        $site = $this->productionSite(['name' => 'Незмінена назва сайту']);
        $primary = app(MonitorManager::class)->primary($site);
        $paused = app(MonitorManager::class)->create($site->id, [
            'name' => 'Saved monitor name', 'type' => 'http', 'enabled' => false, 'config' => [],
        ]);
        DB::table('monitoring_states')->where('monitor_id', $primary->id)->update([
            'availability' => 'planned', 'valid_until' => MonitoringTime::store(MonitoringTime::now()->addMinutes(5)),
        ]);
        $this->actingAs($this->portalUser('pm'));
        $response = $this->get('/portal/monitoring')->assertOk()
            ->assertSee(__('portal.monitoring.status.paused'))
            ->assertSee(__('portal.monitoring.status.planned'))
            ->assertSee('Saved monitor name')
            ->assertDontSee('portal.monitoring.');
        $this->assertSame(0, $response->viewData('totals')['unknown']);
        $this->assertSame(1, $response->viewData('totals')['planned']);
        $detail = $this->get('/portal/monitoring/monitors/'.$primary->id)->assertOk()
            ->assertSee(__('portal.monitoring.help.uptime'))
            ->assertSee(__('portal.monitoring.help.coverage'))
            ->assertSee(__('portal.monitoring.help.manual'))
            ->assertSee(__('portal.monitoring.empty.ssl'))
            ->assertDontSee('100%')
            ->assertDontSee('portal.monitoring.');
        $this->assertSame('planned', DB::table('monitoring_states')->where('monitor_id', $primary->id)->value('availability'));
        $this->assertFalse((bool) DB::table('monitoring_monitors')->where('id', $paused->id)->value('enabled'));
    }

    public function test_unknown_incident_codes_and_diagnostic_evidence_remain_visible_and_escaped(): void
    {
        $monitor = app(MonitorManager::class)->primary($this->productionSite());
        $at = MonitoringTime::store(MonitoringTime::now());
        DB::table('monitoring_incidents')->insert([
            'monitor_id' => $monitor->id, 'generation' => 1, 'started_at' => $at, 'detected_at' => $at,
            'cause' => 'new_error_kind', 'evidence' => json_encode(['up' => false]),
        ]);
        $evidence = ['up' => false, 'error_kind' => 'new_error_kind', 'http_status' => 503, 'response_ms' => 150, 'extra' => '<script>alert(1)</script>'];
        DB::table('monitoring_diagnostics')->insert([
            'monitor_id' => $monitor->id, 'kind' => 'manual', 'day' => '2026-10-12', 'recorded_at' => $at,
            'expires_at' => MonitoringTime::store(MonitoringTime::now()->addDays(14)), 'evidence' => json_encode($evidence),
        ]);
        $this->actingAs($this->portalUser('admin'))->get('/portal/monitoring/monitors/'.$monitor->id)
            ->assertOk()->assertSee('new_error_kind')->assertSee('503')->assertSee('150')
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->assertSame($evidence, json_decode(DB::table('monitoring_diagnostics')->value('evidence'), true));
    }

    public function test_saved_ssl_expiry_uses_current_thresholds_without_mutating_certificate(): void
    {
        $monitor = app(MonitorManager::class)->primary($this->productionSite());
        DB::table('monitoring_settings')->where('id', 1)->update(['ssl_warning_days' => 20, 'ssl_critical_days' => 5]);
        $id = DB::table('monitoring_certificates')->insertGetId([
            'monitor_id' => $monitor->id, 'target_key' => hash('sha256', 'old.example:443'),
            'fingerprint' => str_repeat('a', 64),
            'not_before' => MonitoringTime::store(MonitoringTime::now()->subDays(90)),
            'not_after' => MonitoringTime::store(MonitoringTime::now()->addDays(4)),
            'verified_at' => MonitoringTime::store(MonitoringTime::now()->subDays(10)),
        ]);
        $this->actingAs($this->portalUser('admin'));
        foreach ([4 => 'ssl_saved_critical', 18 => 'ssl_saved_warning', 21 => 'ssl_saved_outside', -1 => 'ssl_saved_expired'] as $days => $label) {
            DB::table('monitoring_certificates')->where('id', $id)->update(['not_after' => MonitoringTime::store(MonitoringTime::now()->addDays($days))]);
            $before = (array) DB::table('monitoring_certificates')->where('id', $id)->first();
            $this->get('/portal/monitoring/monitors/'.$monitor->id)->assertOk()
                ->assertSee(__('portal.monitoring.labels.'.$label))
                ->assertSee(__('portal.monitoring.help.ssl_saved_assessment'))
                ->assertDontSee('portal.monitoring.');
            $this->assertSame($before, (array) DB::table('monitoring_certificates')->where('id', $id)->first());
        }
    }
}
