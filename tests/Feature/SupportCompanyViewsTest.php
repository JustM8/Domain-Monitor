<?php

namespace Tests\Feature;

use App\Modules\Shared\Models\Company;
use App\Modules\TelegramSupport\Models\SupportClient;
use App\Modules\TelegramSupport\Models\SupportTopic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class SupportCompanyViewsTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function attach($company, $topic, $user): void
    {
        $company->supportUsers()->attach($user->id, ['support_topic_id' => $topic->id]);
    }

    private function client(?int $companyId, string $brand, string $name): SupportClient
    {
        $id = 5000 + SupportClient::count();
        return SupportClient::create(['company_id' => $companyId, 'company_name' => $brand, 'full_name' => $name,
            'telegram_user_id' => (string) $id, 'telegram_chat_id' => (string) $id,
            'email' => 'CLIENT_SECRET_EMAIL@example.com', 'phone' => 'SECRET_PHONE',
            'description' => 'SECRET_DESCRIPTION']);
    }

    private function fixture(): array
    {
        $topics = SupportTopic::orderBy('id')->get();
        $topics[0]->update(['label' => 'Own direction A']);
        $topics[1]->update(['label' => 'Own direction B']);
        $topics[2]->update(['label' => 'Hidden direction C']);
        $manager = $this->portalUser('manager', 'active', ['name' => 'Viewer person']);
        $other = $this->portalUser('manager', 'active', ['name' => 'Hidden responsible person']);
        $own = Company::create(['name' => 'Own internal company', 'note' => 'SECRET_COMPANY_NOTE', 'contact' => 'SECRET_COMPANY_CONTACT']);
        $foreign = Company::create(['name' => 'Foreign internal company']);
        $unassigned = Company::create(['name' => 'Unassigned internal company']);
        $deleted = Company::create(['name' => 'Deleted internal company']);
        $this->attach($own, $topics[0], $manager);
        $this->attach($own, $topics[1], $manager);
        $this->attach($own, $topics[2], $other);
        $this->attach($foreign, $topics[2], $other);
        $this->attach($deleted, $topics[0], $manager);
        $deleted->delete();
        $this->client($own->id, 'External support brand', 'Linked support contact');
        $this->client($foreign->id, 'Foreign support brand', 'Foreign support contact');
        $this->client(null, $own->name, 'Unlinked matching contact');
        $this->site(['name' => 'SECRET_SITE', 'company_id' => $own->id]);

        return compact('manager', 'other', 'own', 'foreign', 'unassigned', 'deleted', 'topics');
    }

    public function test_manager_has_only_unique_own_companies_directions_and_real_clients(): void
    {
        extract($this->fixture());
        $before = DB::table('company_support_assignments')->get()->toArray();
        $response = $this->actingAs($manager)->get('/portal/support/companies')->assertOk();
        $response->assertSee('Own internal company')->assertSee('Own direction A')->assertSee('Own direction B')
            ->assertSee('External support brand')->assertSee('Linked support contact')
            ->assertDontSee('Hidden direction C')->assertDontSee('Hidden responsible person')
            ->assertDontSee('Foreign internal company')->assertDontSee('Foreign support contact')
            ->assertDontSee('Unassigned internal company')->assertDontSee('Deleted internal company')
            ->assertDontSee('Unlinked matching contact')->assertDontSee('SECRET_SITE')
            ->assertDontSee('SECRET_COMPANY_NOTE')->assertDontSee('CLIENT_SECRET_EMAIL')
            ->assertDontSee('SECRET_PHONE')->assertDontSee('SECRET_DESCRIPTION')
            ->assertDontSee('name="user_id"', false)->assertDontSee('Усі компанії')
            ->assertViewHas('companies', fn ($records) => $records->total() === 1 && $records->count() === 1);
        $this->get('/portal/support/companies/'.$own->id)->assertOk()
            ->assertSee('Own direction A')->assertSee('Own direction B')->assertSee('External support brand')
            ->assertDontSee('Hidden direction C')->assertDontSee('Hidden responsible person')
            ->assertDontSee('SECRET_SITE')->assertDontSee('SECRET_COMPANY_CONTACT')
            ->assertDontSee('Призначення у Companies');
        $this->assertEquals($before, DB::table('company_support_assignments')->get()->toArray());
    }

    public function test_manager_cannot_spoof_employee_scope_or_detail_url(): void
    {
        extract($this->fixture());
        $this->actingAs($manager);
        foreach (['?user_id='.$other->id, '?scope=all', '?scope=all&user_id='.$manager->id] as $query) {
            $this->get('/portal/support/companies'.$query)->assertForbidden();
            $this->get('/portal/support/companies/'.$own->id.$query)->assertForbidden();
        }
        foreach ([$foreign, $unassigned, $deleted] as $company) {
            $this->get('/portal/support/companies/'.$company->id)->assertNotFound()->assertDontSee($company->name);
        }
        $this->get('/portal/support/companies?user_id='.$manager->id)->assertOk();
        $this->get('/portal/support/companies?search=Foreign')->assertOk()
            ->assertViewHas('companies', fn ($records) => $records->total() === 0);
        $this->get('/portal/users/'.$other->id)->assertForbidden();
        $this->post('/portal/support/companies/'.$own->id)->assertStatus(405);
    }

    public static function supervisors(): array
    {
        return [['admin'], ['pm']];
    }

    /** @dataProvider supervisors */
    public function test_supervisor_can_browse_all_select_employee_and_open_details(string $role): void
    {
        extract($this->fixture());
        $actor = $this->portalUser($role);
        $this->attach($foreign, $topics[0], $actor);
        $this->actingAs($actor)->get('/portal/support/companies?scope=all')->assertOk()
            ->assertSee('Own internal company')->assertSee('Foreign internal company')->assertSee('Unassigned internal company')
            ->assertSee('Hidden responsible person')->assertDontSee('Deleted internal company')
            ->assertViewHas('companies', fn ($records) => $records->total() === 3);
        $this->get('/portal/support/companies?scope=mine')->assertOk()
            ->assertSee('Foreign internal company')->assertDontSee('Own internal company')
            ->assertViewHas('companies', fn ($records) => $records->total() === 1);
        $this->get('/portal/support/companies?user_id='.$manager->id)->assertOk()
            ->assertSee('Own internal company')->assertSee('Own direction A')->assertDontSee('Hidden direction C')
            ->assertViewHas('companies', fn ($records) => $records->total() === 1);
        $this->get('/portal/support/companies/'.$unassigned->id.'?scope=all')->assertOk()
            ->assertSee('Немає призначень.')->assertSee('Немає пов’язаних клієнтів Support.');
        $this->get('/portal/support/companies/'.$own->id.'?scope=all')->assertOk()
            ->assertSee('Hidden direction C')->assertSee('Hidden responsible person')->assertSee('Призначення у Companies');
        $this->get('/portal/support/companies/'.$foreign->id.'?user_id='.$manager->id)->assertNotFound();
        $this->get('/portal/support/companies?user_id=999999')->assertNotFound();
    }

    public function test_pm_defaults_to_own_assignments_and_can_view_users_without_write(): void
    {
        extract($this->fixture());
        $pm = $this->portalUser('pm');
        $this->attach($foreign, $topics[0], $pm);
        $this->actingAs($pm)->get('/portal/support/companies')->assertOk()
            ->assertSee('Foreign internal company')->assertDontSee('Own internal company')
            ->assertViewHas('companies', fn ($records) => $records->total() === 1);
        $this->get('/portal/users')->assertOk()->assertSee('portal/users/'.$manager->id, false);
        $this->get('/portal/users/'.$manager->id)->assertOk()->assertSee($manager->email)
            ->assertSee('Own internal company')->assertSee('Own direction A')->assertSee('Own direction B')
            ->assertDontSee('Hidden direction C')->assertDontSee('Foreign internal company')
            ->assertDontSee('Редагувати')->assertViewHas('companies', fn ($records) => $records->total() === 1);
        $this->assertFalse($pm->canPortal('users.write'));
        $this->get('/portal/users/'.$manager->id.'/edit')->assertForbidden();
        $this->put('/portal/users/'.$manager->id, ['name' => 'Changed'])->assertForbidden();
        $this->get('/portal/users/'.$pm->id)->assertOk()->assertSee('Foreign internal company');
    }

    public function test_admin_can_view_every_user_role_and_empty_assignments_are_handled(): void
    {
        extract($this->fixture());
        $admin = $this->portalUser('admin');
        $developer = $this->portalUser('developer');
        $this->attach($own, $topics[0], $developer);
        $manager->update(['is_active' => false]);
        $this->actingAs($admin)->get('/portal/users/'.$manager->id)->assertOk()
            ->assertSee('Вимкнений')->assertSee('Own internal company')->assertSee('Редагувати');
        $this->get('/portal/users/'.$developer->id)->assertOk()->assertSee('Немає закріплених компаній.')
            ->assertViewHas('companies', fn ($records) => $records->total() === 0);
        $this->get('/portal/users/'.$admin->id)->assertOk()->assertSee('Немає закріплених компаній.');
        $this->get('/portal/support/companies')->assertOk()
            ->assertViewHas('companies', fn ($records) => $records->total() === 3);
        $this->get('/portal/support/companies?user_id='.$manager->id)->assertOk()->assertSee('Own internal company');
    }

    public function test_missing_client_name_link_does_not_infer_a_company_and_fallback_contact_works(): void
    {
        $manager = $this->portalUser('manager');
        $topic = SupportTopic::first();
        $company = Company::create(['name' => 'No linked clients']);
        $this->attach($company, $topic, $manager);
        $this->client(null, $company->name, 'Must not be matched');
        $this->actingAs($manager)->get('/portal/support/companies/'.$company->id)->assertOk()
            ->assertSee('Немає пов’язаних клієнтів Support.')->assertDontSee('Must not be matched');
        $this->client($company->id, '', 'Fallback contact');
        $this->get('/portal/support/companies/'.$company->id)->assertOk()->assertSee('Fallback contact');
    }

    public function test_access_gates_navigation_and_validation(): void
    {
        $manager = $this->portalUser('manager');
        $this->get('/portal/support/companies')->assertRedirect('/login');
        $this->get('/portal/users/'.$manager->id)->assertRedirect('/login');
        $this->actingAs($this->portalUser('developer'))->get('/portal/support/companies')->assertForbidden();
        $this->get('/portal/users/'.$manager->id)->assertForbidden();
        $this->actingAs($this->portalUser('manager', 'pending'))->get('/portal/support/companies')->assertRedirect('/portal/pending-approval');
        $this->actingAs($manager)->get('/portal/support')->assertOk()->assertSee('Мої компанії');
        $this->getJson('/portal/support/companies?user_id[]=1')->assertUnprocessable();
        $this->getJson('/portal/support/companies?scope=invalid')->assertUnprocessable();
        $this->getJson('/portal/support/companies?search[]=1')->assertUnprocessable();
        $this->actingAs($this->portalUser('pm'))->get('/portal/users/add')->assertForbidden();
        $this->get('/portal/users/999999')->assertNotFound();
    }

    public function test_paginated_views_keep_unique_counts_and_filter_links(): void
    {
        $manager = $this->portalUser('manager');
        $topics = SupportTopic::orderBy('id')->get();
        for ($i = 1; $i <= 23; $i++) {
            $company = Company::create(['name' => sprintf('Paged %02d', $i)]);
            $this->attach($company, $topics[0], $manager);
            $this->attach($company, $topics[1], $manager);
        }
        $this->actingAs($this->portalUser('pm'))->get('/portal/support/companies?user_id='.$manager->id.'&page=2')
            ->assertOk()->assertViewHas('companies', fn ($records) => $records->total() === 23 && $records->count() === 3)
            ->assertSee('user_id='.$manager->id, false);
        $this->get('/portal/users/'.$manager->id.'?page=2')->assertOk()
            ->assertViewHas('companies', fn ($records) => $records->total() === 23 && $records->count() === 3);
    }
}