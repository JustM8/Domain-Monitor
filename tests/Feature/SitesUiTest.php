<?php
namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class SitesUiTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;
    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        return new DOMXPath($document);
    }

    public function test_validation_reopens_editor_and_retains_values_without_mutating_the_site(): void
    {
        $site = $this->site(['name'=>'Original name']);
        $this->actingAs($this->portalUser('admin'));
        $this->from('/portal/sites/'.$site->id)->put('/portal/sites/'.$site->id, [
            'name'=>'Draft name', 'url'=>'invalid-url', 'site_type'=>'3d', 'environment'=>'dev',
            'display_mode'=>'iframe', 'embed_origins_text'=>'https://client.example.test',
            'repo_url'=>'https://example.test/draft', 'note'=>'Draft note',
        ])->assertSessionHasErrors('url');
        $response = $this->get('/portal/sites/'.$site->id)->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertSame(1, $xpath->query('//*[@id="site-edit-panel" and @data-sites-edit-open="1"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-ui-validation-summary and @role="alert"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="url" and @value="invalid-url" and @aria-invalid="true"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="site_type"]/option[@value="3d" and @selected]')->length);
        $response->assertSee('Draft name')->assertSee('Draft note')->assertSee('https://example.test/draft');
        $this->assertSame('Original name', $site->fresh()->name);
        $form = $xpath->query('//*[@id="site-edit-panel"]/form')->item(0);
        $this->assertSame('POST', $form->getAttribute('method'));
        $this->assertSame(1, $xpath->query('//*[@id="site-edit-panel"]//input[@name="_method" and @value="PUT"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="site-edit-panel"]//input[@name="_token"]')->length);
        foreach (['name','url','site_type','environment','admin_url','admin_login','admin_password','status_id','company_id','repo_url','branch','cms','version','note','display_mode','embed_origins_text'] as $name) {
            $field = $xpath->query('//*[@id="site-edit-panel"]//*[@name="'.$name.'"]')->item(0);
            $this->assertNotNull($field,$name);
            $this->assertSame(1,$xpath->query('//label[@for="'.$field->getAttribute('id').'"]')->length,$name.' label');
        }
    }

    public function test_management_forms_keep_role_gates_and_original_reason_payloads(): void
    {
        $site = $this->site(['is_active'=>false,'remote_control_enabled'=>true,'disabled_reason'=>'Maintenance reason']);
        $admin=$this->portalUser('admin');$pm=$this->portalUser('pm');$developer=$this->portalUser('developer');
        $this->actingAs($admin);
        $html=$this->get('/portal/sites/'.$site->id)->assertOk()->assertSee('Maintenance reason')->getContent();
        $xpath=$this->xpath($html);
        $this->assertSame(1,$xpath->query('//form[@action="'.route('portal.sites.enable',$site).'"]//input[@name="control_reason" and @required and @maxlength="2000"]')->length);
        $this->assertSame(0,$xpath->query('//input[@name="disabled_reason"]')->length);
        $site->update(['is_active'=>true]);
        $xpath=$this->xpath($this->get('/portal/sites/'.$site->id)->assertOk()->getContent());
        $this->assertSame(1,$xpath->query('//form[@action="'.route('portal.sites.disable',$site).'"]//input[@name="disabled_reason" and @required and @maxlength="2000"]')->length);
        $this->actingAs($pm);
        $xpath=$this->xpath($this->get('/portal/sites/'.$site->id)->assertOk()->getContent());
        $this->assertSame(0,$xpath->query('//*[@data-site-edit-entry]')->length);
        $this->assertSame(1,$xpath->query('//form[@action="'.route('portal.sites.disable',$site).'"]')->length);
        $this->assertSame(0,$xpath->query('//form[@action="'.route('portal.sites.destroy',$site).'"]/input[@name="_method" and @value="DELETE"]')->length);
        $this->actingAs($developer);
        $xpath=$this->xpath($this->get('/portal/sites/'.$site->id)->assertOk()->getContent());
        $this->assertSame(1,$xpath->query('//*[@data-site-edit-entry]')->length);
        $this->assertSame(0,$xpath->query('//select[@name="remote_control_enabled"]')->length);
        $this->assertSame(0,$xpath->query('//form[@action="'.route('portal.sites.disable',$site).'"]')->length);
    }
}
