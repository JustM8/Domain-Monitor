<?php

namespace Tests\Feature;

use App\Modules\Monitoring\Services\MonitorManager;
use App\Modules\Monitoring\Services\MonitoringSettings;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class PortalUiContractsTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($dom);
    }

    private function primary(): object
    {
        return app(MonitorManager::class)->primary($this->productionSite());
    }

    private function assertUniqueIds(DOMXPath $xpath): void
    {
        $seen = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            $id = $element->getAttribute('id');
            $this->assertArrayNotHasKey($id, $seen, 'Duplicate UI id: '.$id);
            $seen[$id] = true;
        }
    }

    public function test_monitoring_create_and_filter_keep_enum_values_and_old_input(): void
    {
        $this->withoutExceptionHandling();
        $this->primary();
        $this->actingAs($this->portalUser('pm'));
        $response = $this->withSession(['_old_input' => [
            'name' => 'Unchanged <monitor>', 'type' => 'heartbeat', 'recipient_mode' => 'explicit',
        ]])->get('/portal/monitoring?search=needle&type=heartbeat')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertUniqueIds($xpath);
        foreach ($xpath->query('//select[@name="type"]') as $select) {
            $values = [];
            foreach ($xpath->query('./option', $select) as $option) {
                $this->assertTrue($option->hasAttribute('value'), 'Translated enum options need explicit values.');
                if ($option->getAttribute('value') !== '') {
                    $values[] = $option->getAttribute('value');
                }
            }
            $this->assertSame(['http', 'heartbeat'], $values);
        }
        $modes = [];
        foreach ($xpath->query('//select[@name="recipient_mode"]/option') as $option) {
            $modes[] = $option->getAttribute('value');
        }
        $this->assertSame(['inherit', 'explicit', 'mute'], $modes);
        $this->assertSame(1, $xpath->query('//select[@name="recipient_mode"]/option[@value="explicit" and @selected]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="name" and @value="Unchanged <monitor>"]')->length);
        $create = $xpath->query('//form[@action="'.route('portal.monitoring.store').'" and translate(@method,"post","POST")="POST"]');
        $this->assertSame(1, $create->length);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $create->item(0))->length);
        $this->assertSame(1, $xpath->query('.//input[@name="enabled" and @type="hidden" and @value="0"]', $create->item(0))->length);
        $this->assertSame(1, $xpath->query('.//input[@name="enabled" and @type="checkbox" and @value="1"]', $create->item(0))->length);
        foreach (['custom_interval_seconds', 'timeout_seconds', 'failure_threshold', 'recovery_threshold'] as $field) {
            $this->assertSame(1, $xpath->query('.//input[@name="'.$field.'" and @value=""]', $create->item(0))->length);
        }
        $this->assertStringContainsString(__('portal.monitoring.help.interval'), $response->getContent());
        $this->assertStringNotContainsString('<monitor>', $response->getContent());
    }

    public function test_monitor_update_preserves_route_put_type_lock_and_config_names(): void
    {
        $monitor = $this->primary();
        $this->actingAs($this->portalUser('pm'));
        $response = $this->get('/portal/monitoring/monitors/'.$monitor->id)->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertUniqueIds($xpath);
        $forms = $xpath->query('//form[@action="'.route('portal.monitoring.update', $monitor->id).'"]');
        $form = null;
        foreach ($forms as $candidate) {
            if ($xpath->query('.//input[@name="_method" and @value="PUT"]', $candidate)->length === 1) {
                $form = $candidate;
                break;
            }
        }
        $this->assertNotNull($form);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        $this->assertSame(1, $xpath->query('.//select[@name="type" and @disabled]', $form)->length);
        foreach (['url', 'status_codes', 'content', 'respect_site_control', 'recipient_mode'] as $field) {
            $this->assertGreaterThanOrEqual(1, $xpath->query('.//*[@name="'.$field.'"]', $form)->length, $field);
        }
        $this->assertStringContainsString(__('portal.monitoring.help.configuration'), $response->getContent());
    }

    public function test_heartbeat_issue_revoke_and_completion_fields_preserve_protocol_values(): void
    {
        $monitor = app(MonitorManager::class)->create($this->productionSite()->id, [
            'name' => 'Daily completion', 'type' => 'heartbeat', 'enabled' => true,
            'config' => ['expected_interval_seconds' => 86400, 'grace_seconds' => 300],
        ]);
        $this->actingAs($this->portalUser('admin'));
        $credential = 'test-public.test-secret<script>';
        $response = $this->withSession(['heartbeatCredential' => $credential])->get('/portal/monitoring/monitors/'.$monitor->id)->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertUniqueIds($xpath);
        $form = $xpath->query('//form[@action="'.route('portal.monitoring.credential', $monitor->id).'"]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(1, $xpath->query('.//input[@name="_token"]', $form)->length);
        $this->assertSame(1, $xpath->query('.//button[@name="revoke" and @value="1"]', $form)->length);
        $this->assertSame(1, $xpath->query('.//input[@name="overlap_seconds" and @value="0"]', $form)->length);
        $this->assertSame(1, $xpath->query('//input[@name="expected_interval_seconds" and @value="86400"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="grace_seconds" and @value="300"]')->length);
        $this->assertSame(0, $xpath->query('//form[@action="'.route('portal.monitoring.check', $monitor->id).'"]')->length);
        $this->assertStringContainsString('Authorization: Bearer', $response->getContent());
        $this->assertStringContainsString('job_run_id', $response->getContent());
        $this->assertStringContainsString(e($credential), $response->getContent());
        $this->assertStringContainsString(__('portal.monitoring.help.credentials'), $response->getContent());
        $this->assertStringNotContainsString('test-secret<script>', $response->getContent());
    }

    public function test_settings_keep_typed_field_names_without_tcp_ports(): void
    {
        foreach (['admin', 'pm'] as $role) {
            $this->actingAs($this->portalUser($role));
            $response = $this->get('/portal/monitoring/settings')->assertOk();
            $xpath = $this->xpath($response->getContent());
            $this->assertUniqueIds($xpath);
            foreach (array_keys(MonitoringSettings::DEFAULTS) as $field) {
                $this->assertSame(1, $xpath->query('//*[@name="'.$field.'"]')->length, $field);
            }
            $this->assertSame(0, $xpath->query('//input[@name="tcp_allowed_ports"]')->length);
            $this->assertStringContainsString(__('portal.monitoring.settings.success_help'), $response->getContent());
            $this->assertStringNotContainsString('portal.monitoring.', $response->getContent());
        }
    }

    public function test_monitoring_permissions_and_shell_navigation_remain_role_scoped(): void
    {
        foreach (['admin', 'pm'] as $role) {
            $this->actingAs($this->portalUser($role))->get('/portal/monitoring')->assertOk()
                ->assertSee(__('portal.shell.monitoring'))->assertSee(__('portal.shell.theme_system'));
        }
        foreach (['developer', 'manager'] as $role) {
            $this->actingAs($this->portalUser($role))->get('/portal/monitoring')->assertForbidden();
            $this->get('/portal/profile')->assertOk()->assertDontSee('href="'.route('portal.monitoring.index').'"', false);
        }
    }
}
