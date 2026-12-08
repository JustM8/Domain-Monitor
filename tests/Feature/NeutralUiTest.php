<?php

namespace Tests\Feature;

use DOMDocument;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class NeutralUiTest extends TestCase
{
    use \Tests\Concerns\CreatesPortalRecords, \Illuminate\Foundation\Testing\RefreshDatabase;
    public function test_generic_errors_escape_messages_and_do_not_need_monitoring_context(): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag(['name' => ['The name field is required. <script>bad()</script>']]));
        view()->share('errors', $bag);
        $html = Blade::render('<x-ui.field-error name="name" /><x-ui.validation-summary id="generic-summary" />');
        $this->assertStringContainsString(e($bag->first('name')), $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('Назва монітора', $html);
        $this->assertStringContainsString('aria-labelledby="generic-summary-title"', $html);
        $this->assertStringContainsString('id="generic-summary-title"', $html);
        $this->assertStringContainsString('Перевірте введені дані', $html);
    }

    public function test_formatter_context_is_explicit_and_does_not_leak_to_a_sibling(): void
    {
        $bag = new ViewErrorBag;
        $original = ['name' => ['The name field is required.']];
        $bag->put('default', new MessageBag($original));
        view()->share('errors', $bag);
        $html = Blade::render('<x-ui.scope message-view="portal.monitoring.ui-message"><x-ui.field-error name="name" /></x-ui.scope><x-ui.validation-summary />');
        $this->assertStringContainsString('Назва монітора', $html);
        $this->assertStringContainsString('The name field is required.', $html);
        $this->assertSame($original, $bag->getBag('default')->getMessages());
    }

    public function test_modal_is_named_neutral_and_disabled_controls_keep_their_semantics(): void
    {
        $html = Blade::render('<x-ui.modal id="example" title="Example"><x-ui.button disabled>Disabled</x-ui.button><x-ui.button href="/danger" disabled>Link</x-ui.button></x-ui.modal>');
        $this->assertStringNotContainsString('monitoring-ui', $html);
        $this->assertStringContainsString('aria-labelledby="example-title"', $html);
        $this->assertStringContainsString('id="example-title"', $html);
        $this->assertStringContainsString('data-ui-modal', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringNotContainsString('href="/danger"', $html);
    }

    public function test_business_badges_keep_background_and_meet_normal_text_contrast(): void
    {
        $colors = ['#d7dde5', '#ffffff', '#000000', '#777777', '#64748b', '#465fff', '#ff0000', '#00ff00', '#0000ff'];
        foreach (\App\Modules\Shared\Models\Status::defaultCatalog() as $status) $colors[] = $status['color'];
        foreach (array_unique($colors) as $color) {
            $html = Blade::render('<x-ui.business-status :color="$color">Status</x-ui.business-status>', ['color' => $color]);
            $dom = new DOMDocument;
            @$dom->loadHTML($html);
            $style = $dom->getElementsByTagName('span')->item(0)->getAttribute('style');
            $this->assertStringContainsString('background-color: '.$color.';', $style);
            preg_match('/(?<!-)color: (#[0-9a-f]{6});/', $style, $match);
            $luminance = static function ($hex) {
                $v = [];
                foreach ([1,3,5] as $offset) {
                    $c = hexdec(substr($hex, $offset, 2)) / 255;
                    $v[] = $c <= .04045 ? $c / 12.92 : pow(($c + .055) / 1.055, 2.4);
                }
                return .2126*$v[0] + .7152*$v[1] + .0722*$v[2];
            };
            $a = $luminance($color); $b = $luminance($match[1]);
            $this->assertGreaterThanOrEqual(4.5, (max($a, $b)+.05)/(min($a, $b)+.05), $color);
        }
    }

    public function test_invalid_business_color_cannot_inject_css(): void
    {
        $html = Blade::render('<x-ui.business-status :color="$color">Status</x-ui.business-status>', ['color' => '#fff;position:fixed']);
        $this->assertStringNotContainsString('position:', $html);
        $this->assertStringContainsString('background-color: #64748b;', $html);
    }

    public function test_monitoring_field_error_keeps_its_formatter_inside_the_content_section(): void
    {
        $site = $this->site();
        $monitor = app(\App\Modules\Monitoring\Services\MonitorManager::class)->primary($site);
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag(['name' => ['The name field is required.']]));
        $html = $this->actingAs($this->portalUser('pm'))->withSession(['errors' => $bag])->get('/portal/monitoring/monitors/'.$monitor->id)->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $message = $xpath->query('//*[@id="field-error-name"]')->item(0);
        $this->assertNotNull($message);
        $this->assertStringContainsString('Назва монітора', $message->textContent);
        $this->assertStringNotContainsString('The name field', $message->textContent);
    }

    public function test_pilot_preserves_post_contract_and_old_non_secret_input_on_validation(): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag(['name' => ['Generic error']]));
        $html = $this->actingAs($this->portalUser('admin'))->withSession(['errors' => $bag, '_old_input' => ['name' => 'Unsaved status']])->get('/portal/statuses/add')->assertOk()->getContent();
        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('value="Unsaved status"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('Generic error', $html);
        $this->assertStringContainsString('method="POST"', $html);
    }
}
