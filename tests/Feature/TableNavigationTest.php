<?php
namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;
use Tests\Concerns\CreatesPortalRecords;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TableNavigationTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;
    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        return new DOMXPath($dom);
    }
    public function test_default_table_keeps_existing_contract_without_navigation(): void
    {
        $html = Blade::render('<x-ui.table caption="Existing" :headers="[\'Name\']"><tr><td>Value</td></tr></x-ui.table>');
        $this->assertStringContainsString('class="adm-table"', $html);
        $this->assertStringContainsString('tabindex="0"', $html);
        $this->assertStringNotContainsString('data-ui-table', $html);
        $this->assertSame(1, $this->xpath($html)->query('//thead/tr/th[@scope="col"]')->length);
    }
    public function test_opt_in_has_one_named_scroll_region_and_safe_no_js_fallback(): void
    {
        $html = Blade::render('<x-ui.table caption="Sites & actions" scroll-navigation region-id="sites"><x-slot:head><tr><th>Name</th></tr></x-slot:head><tr><td><a href="/existing">Details</a></td></tr></x-ui.table>');
        $x = $this->xpath($html);
        $this->assertSame(1, $x->query('//*[@data-ui-table-region and @role="region" and @id="sites" and @tabindex="0"]')->length);
        $this->assertSame(2, $x->query('//button[@type="button" and @disabled and @aria-controls="sites"]')->length);
        $this->assertSame(1, $x->query('//*[@data-ui-table-controls and @hidden]')->length);
        $this->assertSame(1, $x->query('//table/caption')->length);
        $this->assertSame(1, $x->query('//tbody/tr/td/a[@href="/existing"]')->length);
        $this->assertSame('Sites & actions', $x->query('//*[@id="sites"]')->item(0)->getAttribute('aria-label'));
        $this->assertStringNotContainsString('table-responsive', $html);
    }
    public function test_multiple_tables_have_unique_control_targets_and_escape_captions(): void
    {
        $html = Blade::render('<x-ui.table caption="&lt;script&gt;bad&lt;/script&gt;" scroll-navigation><tr><td>A</td></tr></x-ui.table><x-ui.table caption="Second" scroll-navigation><tr><td>B</td></tr></x-ui.table>');
        $x = $this->xpath($html); $ids = [];
        foreach ($x->query('//*[@data-ui-table-region]') as $region) $ids[] = $region->getAttribute('id');
        $this->assertCount(2, array_unique($ids));
        foreach ($x->query('//button[@aria-controls]') as $button) $this->assertContains($button->getAttribute('aria-controls'), $ids);
        $this->assertSame(0, $x->query('//script')->length);
    }
    public function test_sites_pilot_retains_columns_filters_actions_and_pagination(): void
    {
        $site = $this->site();
        $response = $this->actingAs($this->portalUser('admin'))->get('/portal/sites?search=example&environment=prod');
        $response->assertOk(); $html = $response->getContent(); $x = $this->xpath($html);
        $this->assertSame(6, $x->query('//*[@data-ui-table-region]/table/thead/tr/th')->length);
        foreach (['search','status_id','company_id','site_type','environment','display_mode'] as $name) $this->assertGreaterThan(0, $x->query('//*[@name="'.$name.'"]')->length);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString(route('portal.sites.show', $site), $html);
        $this->assertSame(0, $x->query('//*[@data-ui-table-region]//*[contains(concat(" ",normalize-space(@class)," ")," table-responsive ")]')->length);
    }
}