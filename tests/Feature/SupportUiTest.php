<?php
namespace Tests\Feature;

use App\Modules\Shared\Models\Company;
use App\Modules\TelegramSupport\Models\{SupportClient, SupportTopic};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class SupportUiTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function dom(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        return new \DOMXPath($document);
    }

    public function test_settings_checkbox_payload_selection_clear_and_invalid_old_values(): void
    {
        $admin = $this->portalUser('admin');
        $manager = $this->portalUser('manager');
        $topic = SupportTopic::first();
        $topic->responsibleUsers()->sync([$manager->id]);
        $this->actingAs($admin);
        $response = $this->get('/portal/support/settings')->assertOk();
        $xpath = $this->dom($response->getContent());
        $name = 'topics[0][responsible_user_ids][]';
        $this->assertSame(1, $xpath->query('//form[@id="support-settings-form"]//input[@name="'.$name.'" and @value="'.$manager->id.'" and @checked]')->length);
        $this->assertSame(0, $xpath->query('//form[@id="support-settings-form"]//select[@multiple]')->length);
        $this->assertSame(1, $xpath->query('//form[@id="support-settings-form"]//button[@type="submit"]')->length);
        $row = ['id' => $topic->id, 'label' => $topic->label, 'is_active' => '1', 'responsible_user_ids' => [(string) $admin->id]];
        $this->post('/portal/support/settings', ['topics' => [$row]])->assertRedirect();
        $this->assertSame([$admin->id], $topic->responsibleUsers()->pluck('users.id')->all());
        unset($row['responsible_user_ids']);
        $this->post('/portal/support/settings', ['topics' => [$row]])->assertRedirect();
        $this->assertSame(0, $topic->responsibleUsers()->count());
        $row['sort_order'] = -1;
        $row['responsible_user_ids'] = [(string) $manager->id];
        $this->from('/portal/support/settings')->post('/portal/support/settings', ['topics' => [7 => $row]])->assertSessionHasErrors('topics.7.sort_order');
        $html = $this->get('/portal/support/settings')->assertOk()->getContent();
        $xpath = $this->dom($html);
        $this->assertSame(1, $xpath->query('//input[@name="topics[7][responsible_user_ids][]" and @value="'.$manager->id.'" and @checked]')->length);
        $this->assertSame(1, $xpath->query('//details[@data-topic-index="7" and @open]')->length);
    }

    public function test_manager_settings_are_read_only_and_client_fields_keep_their_contract(): void
    {
        $admin = $this->portalUser('admin');
        $manager = $this->portalUser('manager');
        $company = Company::create(['name' => 'Internal company']);
        $client = SupportClient::create(['company_id' => $company->id, 'company_name' => 'Client brand', 'full_name' => 'Client contact', 'telegram_user_id' => '99881', 'telegram_chat_id' => '99881', 'state' => 'ready']);
        $this->actingAs($manager);
        $xpath = $this->dom($this->get('/portal/support/settings')->assertOk()->getContent());
        $this->assertSame(0, $xpath->query('//form[@id="support-settings-form"]//button[@type="submit"]')->length);
        $this->assertSame(0, $xpath->query('//input[contains(@name,"responsible_user_ids") and not(@disabled)]')->length);
        $this->post('/portal/support/settings', ['topics' => []])->assertForbidden();
        $html = $this->get('/portal/support/clients/'.$client->id.'/edit')->assertOk()->getContent();
        $xpath = $this->dom($html);
        foreach (['full_name','company_name','telegram_user_id','telegram_chat_id','telegram_username','telegram_first_name','telegram_last_name','email','phone','position','description'] as $field) {
            $this->assertSame(1, $xpath->query('//*[@name="'.$field.'" and @readonly]')->length, $field);
            $id = $xpath->query('//*[@name="'.$field.'"]')->item(0)->getAttribute('id');
            $this->assertSame(1, $xpath->query('//label[@for="'.$id.'"]')->length, $field.' label');
        }
        $this->assertSame(1, $xpath->query('//select[@name="company_id" and @disabled]')->length);
        $this->assertSame(0, $xpath->query('//input[@name="state"]')->length);
        $this->actingAs($admin)->put('/portal/support/clients/'.$client->id, ['telegram_user_id'=>'99881','telegram_chat_id'=>'99881','company_id'=>$company->id,'company_name'=>'Updated brand'])->assertRedirect();
        $this->assertSame('ready', $client->fresh()->state);
        $this->assertSame('Updated brand', $client->fresh()->company_name);
        $this->assertSame($company->id, $client->fresh()->company_id);
    }
}
