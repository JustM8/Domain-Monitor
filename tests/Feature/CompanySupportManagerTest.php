<?php

namespace Tests\Feature;

use App\Modules\Shared\Models\Company;
use App\Modules\TelegramSupport\Models\SupportTopic;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class CompanySupportManagerTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function topics()
    {
        return SupportTopic::orderBy('id')->get();
    }

    private function rows(array $pairs): array
    {
        return array_map(fn ($topicId, $users) => ['topic_id' => $topicId, 'user_ids' => $users], array_keys($pairs), array_values($pairs));
    }

    private function assign(Company $company, $topic, $user): void
    {
        $company->supportUsers()->attach($user->id, ['support_topic_id' => $topic->id]);
    }

    public static function actors(): array
    {
        return [['admin'], ['pm']];
    }

    /** @dataProvider actors */
    public function test_multiple_assignments_create_edit_clear_and_omit(string $role): void
    {
        $actor = $this->portalUser($role);
        $one = $this->portalUser('manager', 'active', ['name' => 'First person']);
        $two = $this->portalUser('pm', 'active', ['name' => 'Second person']);
        [$a, $b, $c] = $this->topics();
        $rows = $this->rows([$a->id => [$one->id, $two->id, $one->id], $b->id => [$one->id], $c->id => []]);
        $this->actingAs($actor)->get('/portal/companies/add')->assertOk()
            ->assertSee('Відповідальні за напрямками')->assertSee('data-picker-search', false)
            ->assertSee('company-support-assignments.js')->assertSee('First person')->assertSee('Second person');
        $this->post('/portal/companies', ['name' => 'Multiple', 'support_assignments' => $rows])
            ->assertRedirect()->assertSessionHasNoErrors();
        $company = Company::where('name', 'Multiple')->firstOrFail();
        $this->assertSame(3, DB::table('company_support_assignments')->count());
        $this->get('/portal/companies/'.$company->id.'/edit')->assertOk()
            ->assertSee('First person')->assertSee('Second person')
            ->assertViewHas('company', fn ($record) => $record->supportUsers->count() === 3);
        $this->put('/portal/companies/'.$company->id, ['name' => 'Updated', 'support_assignments' => $this->rows([$a->id => [$two->id], $c->id => [$one->id]])])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('company_support_assignments', ['company_id' => $company->id, 'support_topic_id' => $a->id, 'user_id' => $one->id]);
        $this->assertDatabaseHas('company_support_assignments', ['company_id' => $company->id, 'support_topic_id' => $b->id, 'user_id' => $one->id]);
        $this->put('/portal/companies/'.$company->id, ['name' => 'Updated', 'support_assignments' => [['topic_id' => $a->id]]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('company_support_assignments')->count());
        $this->put('/portal/companies/'.$company->id, ['name' => 'Unrelated edit'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('company_support_assignments')->count());
    }

    public function test_developer_and_manager_cannot_change_assignments(): void
    {
        $manager = $this->portalUser('manager');
        $developer = $this->portalUser('developer');
        $company = Company::create(['name' => 'Existing']);
        $topic = $this->topics()->first();
        $this->assign($company, $topic, $manager);
        $this->actingAs($developer)->get('/portal/companies/add')->assertOk()->assertDontSee('data-company-assignments', false);
        $this->get('/portal/companies/'.$company->id.'/edit')->assertOk()->assertDontSee('data-company-assignments', false);
        foreach ([$developer, $manager] as $actor) {
            $this->assertFalse($actor->canPortal('companies.assign'));
            foreach ([null, [], $this->rows([$topic->id => [$actor->id]])] as $rows) {
                $this->actingAs($actor)->post('/portal/companies', ['name' => 'Forbidden', 'support_assignments' => $rows])->assertForbidden();
                $this->put('/portal/companies/'.$company->id, ['name' => 'Forbidden', 'support_assignments' => $rows])->assertForbidden();
            }
        }
        $this->assertFalse($manager->canPortal('companies.read'));
        $this->get('/portal/companies')->assertForbidden();
        $this->actingAs($developer)->put('/portal/companies/'.$company->id, ['name' => 'Developer edit'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('company_support_assignments', 1);
        $this->get('/portal/companies')->assertOk()->assertDontSee('Кількість компаній за співробітником');
    }

    public function test_invalid_topic_user_role_status_and_request_shape_are_rejected_atomically(): void
    {
        $this->actingAs($this->portalUser('admin'));
        $topic = $this->topics()->first();
        $inactiveTopic = $this->topics()->last();
        $inactiveTopic->update(['is_active' => false]);
        $eligible = $this->portalUser('manager');
        $invalidUsers = [
            $this->portalUser('developer'), $this->portalUser('admin'),
            $this->portalUser('manager', 'pending'), $this->portalUser('manager', 'blocked'),
            $this->portalUser('pm', 'active', ['is_active' => false]),
        ];
        foreach ($invalidUsers as $user) {
            $this->postJson('/portal/companies', ['name' => 'Invalid', 'support_assignments' => $this->rows([$topic->id => [$user->id]])])->assertUnprocessable();
        }
        foreach ([
            $this->rows([999999 => [$eligible->id]]),
            $this->rows([$inactiveTopic->id => [$eligible->id]]),
            $this->rows([$topic->id => [999999]]),
            [['topic_id' => $topic->id, 'user_ids' => [$eligible->id]], ['topic_id' => $topic->id, 'user_ids' => []]],
            [['topic_id' => $topic->id, 'user_ids' => 'invalid']],
            [['topic_id' => $topic->id, 'unexpected' => true]],
        ] as $rows) {
            $this->postJson('/portal/companies', ['name' => 'Invalid', 'support_assignments' => $rows])->assertUnprocessable();
        }
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('company_support_assignments', 0);
        $company = Company::create(['name' => 'Original']);
        $this->assign($company, $topic, $eligible);
        $this->putJson('/portal/companies/'.$company->id, ['name' => 'Invalid edit', 'support_assignments' => $this->rows([$topic->id => [999999]])])->assertUnprocessable();
        $this->assertSame('Original', $company->fresh()->name);
        $this->assertDatabaseCount('company_support_assignments', 1);
    }

    public function test_hidden_assignments_survive_and_global_support_is_independent(): void
    {
        $topic = $this->topics()->first();
        $disabledTopic = $this->topics()->last();
        $user = $this->portalUser('manager', 'active', ['name' => 'Editable user']);
        $disabled = $this->portalUser('manager', 'active', ['name' => 'Disabled user']);
        $changedRole = $this->portalUser('manager', 'active', ['name' => 'Changed role user']);
        $company = Company::create(['name' => 'Preserve']);
        foreach ([$user, $disabled, $changedRole] as $person) {
            $this->assign($company, $topic, $person);
        }
        $this->assign($company, $disabledTopic, $user);
        $disabled->update(['is_active' => false]);
        $changedRole->update(['role_id' => $this->portalUser('developer')->role_id]);
        $disabledTopic->update(['is_active' => false]);
        $topic->responsibleUsers()->attach($disabled->id);
        $beforeGlobal = DB::table('support_topic_user')->get()->toArray();
        $this->actingAs($this->portalUser('pm'))->get('/portal/companies/'.$company->id.'/edit')->assertOk()
            ->assertSee('Збережені недоступні призначення')->assertSee('Disabled user')->assertSee('Changed role user');
        $this->put('/portal/companies/'.$company->id, ['name' => 'Preserve', 'support_assignments' => $this->rows([$topic->id => []])])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('company_support_assignments', 3);
        foreach ([$disabled, $changedRole] as $person) {
            $this->assertDatabaseHas('company_support_assignments', ['company_id' => $company->id, 'support_topic_id' => $topic->id, 'user_id' => $person->id]);
        }
        $this->assertDatabaseHas('company_support_assignments', ['company_id' => $company->id, 'support_topic_id' => $disabledTopic->id, 'user_id' => $user->id]);
        $this->assertEquals($beforeGlobal, DB::table('support_topic_user')->get()->toArray());
        $this->putJson('/portal/companies/'.$company->id, ['name' => 'Stale', 'support_assignments' => $this->rows([$disabledTopic->id => []])])->assertUnprocessable();
        $this->assertDatabaseCount('company_support_assignments', 3);
    }

    public static function profileRoles(): array
    {
        return [['manager'], ['pm']];
    }

    /** @dataProvider profileRoles */
    public function test_profile_has_unique_own_companies_and_only_own_topics(string $role): void
    {
        [$a, $b, $c] = $this->topics();
        $a->update(['label' => 'Own direction A']);
        $b->update(['label' => 'Own direction B']);
        $c->update(['label' => 'Private direction C']);
        $user = $this->portalUser($role);
        $other = $this->portalUser('manager', 'active', ['name' => 'Hidden responsible person']);
        $own = Company::create(['name' => 'Own unique company', 'note' => 'SECRET_NOTE', 'contact' => 'SECRET_CONTACT']);
        $foreign = Company::create(['name' => 'Foreign unique company']);
        $deleted = Company::create(['name' => 'Deleted unique company']);
        $this->assign($own, $a, $user);
        $this->assign($own, $b, $user);
        $this->assign($own, $c, $other);
        $this->assign($foreign, $c, $other);
        $this->assign($deleted, $a, $user);
        $deleted->delete();
        $this->site(['company_id' => $own->id, 'name' => 'SECRET_SITE']);
        $this->actingAs($user)->get('/portal/profile?user_id='.$other->id)->assertOk()
            ->assertSee('Own unique company')->assertSee('Own direction A')->assertSee('Own direction B')
            ->assertDontSee('Foreign unique company')->assertDontSee('Deleted unique company')
            ->assertDontSee('Private direction C')->assertDontSee('Hidden responsible person')
            ->assertDontSee('SECRET_NOTE')->assertDontSee('SECRET_CONTACT')->assertDontSee('SECRET_SITE')
            ->assertViewHas('myCompanies', fn ($companies) => $companies->count() === 1
                && $companies->first()->supportUsers->count() === 2
                && $companies->first()->supportUsers->every(fn ($person) => $person->id === $user->id));
        $user->update(['is_active' => false]);
        $this->get('/portal/profile')->assertOk()->assertDontSee('Мої компанії');
    }

    public function test_index_counts_unique_companies_and_dynamic_topics_appear(): void
    {
        [$a, $b] = $this->topics();
        $user = $this->portalUser('manager');
        $pm = $this->portalUser('pm');
        $first = Company::create(['name' => 'Search result']);
        $second = Company::create(['name' => 'Outside search']);
        $this->assign($first, $a, $user);
        $this->assign($first, $b, $user);
        $this->assign($second, $a, $user);
        $this->assign($first, $a, $pm);
        $deleted = Company::create(['name' => 'Deleted']);
        $this->assign($deleted, $a, $user);
        $deleted->delete();
        $this->actingAs($this->portalUser('admin'))->get('/portal/companies?search=Search result')
            ->assertOk()->assertSee('Відповідальні за напрямками')
            ->assertViewHas('companies', fn ($companies) => $companies->total() === 1)
            ->assertViewHas('supportManagerCounts', fn ($counts) =>
                (int) $counts->firstWhere('id', $user->id)->companies_count === 2
                && (int) $counts->firstWhere('id', $pm->id)->companies_count === 1);
        $new = SupportTopic::create(['code' => 'dynamic', 'label' => 'Fifth direction', 'is_active' => true, 'sort_order' => 5]);
        $this->get('/portal/companies/add')->assertOk()->assertSee('Fifth direction');
        $new->update(['is_active' => false]);
        $this->get('/portal/companies/add')->assertOk()->assertDontSee('Fifth direction');
    }

    public function test_assignment_foreign_keys_restrict_user_topic_and_cascade_only_hard_company_delete(): void
    {
        $user = $this->portalUser('manager');
        $topic = $this->topics()->first();
        $company = Company::create(['name' => 'Constraints']);
        $this->assign($company, $topic, $user);
        foreach ([fn () => $this->assign($company, $topic, $user), fn () => $user->delete(), fn () => $topic->delete()] as $operation) {
            try {
                $operation();
                $this->fail('Expected database constraint violation.');
            } catch (QueryException $exception) {
                $this->assertDatabaseCount('company_support_assignments', 1);
            }
        }
        $company->delete();
        $this->assertDatabaseCount('company_support_assignments', 1);
        $company->forceDelete();
        $this->assertDatabaseCount('company_support_assignments', 0);
    }

    public function test_migration_guard_includes_soft_deleted_companies_and_empty_rollback_works(): void
    {
        $migration = require database_path('migrations/2026_10_16_000001_replace_company_support_manager_with_assignments.php');
        $user = $this->portalUser('manager');
        $company = Company::create(['name' => 'Existing company']);
        $site = $this->site(['company_id' => $company->id]);
        $migration->down();
        $this->assertTrue(Schema::hasColumn('companies', 'support_manager_id'));
        $this->assertFalse(Schema::hasTable('company_support_assignments'));
        DB::table('companies')->where('id', $company->id)->update(['support_manager_id' => $user->id, 'deleted_at' => now()]);
        try {
            $migration->up();
            $this->fail('Expected refusal to remove existing assignments.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Оновлення зупинено', $exception->getMessage());
        }
        $this->assertFalse(Schema::hasTable('company_support_assignments'));
        $this->assertTrue(Schema::hasColumn('companies', 'support_manager_id'));
        DB::table('companies')->where('id', $company->id)->update(['support_manager_id' => null, 'deleted_at' => null]);
        $migration->up();
        $this->assertFalse(Schema::hasColumn('companies', 'support_manager_id'));
        $this->assertSame('Existing company', $company->fresh()->name);
        $this->assertSame($company->id, $site->fresh()->company_id);
        $this->assign($company, $this->topics()->first(), $user);
        try {
            $migration->down();
            $this->fail('Expected refusal to discard new assignments.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Rollback зупинено', $exception->getMessage());
        }
        $this->assertDatabaseCount('company_support_assignments', 1);
    }
}