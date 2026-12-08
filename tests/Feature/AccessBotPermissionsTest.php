<?php

namespace Tests\Feature;

use App\Modules\Ftp\Models\FtpAccount;
use App\Modules\Hosting\Models\Hosting;
use App\Modules\Hosting\Models\HostingAccount;
use App\Modules\TelegramAccess\Services\AccessLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class AccessBotPermissionsTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function command(string $text): array
    {
        return ['message' => ['chat' => ['id' => 1001, 'type' => 'private'], 'from' => ['id' => 1001], 'text' => $text]];
    }

    private function callbackPayload(string $data): array
    {
        return ['callback_query' => ['id' => 'cb', 'data' => $data, 'from' => ['id' => 1001], 'message' => ['chat' => ['id' => 1001, 'type' => 'private']]]];
    }

    private function dispatch(array $payload): void
    {
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', config('telegram_access.webhook_secret'))
            ->postJson('/api/telegram/webhook', $payload)->assertOk();
    }

    public function test_manager_links_and_sees_only_own_status_and_cannot_query_technical_data(): void
    {
        $user = $this->portalUser('manager');
        $this->actingAs($user)->post('/portal/profile/telegram/request')->assertRedirect();
        $this->assertNotNull($user->fresh()->telegram_link_token);
        $token = app(AccessLinkService::class)->issue($user->fresh());
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->dispatch($this->command('/start '.$token));
        $this->assertTrue($user->fresh()->telegramIsLinked());
        $last = Http::recorded()->last()[0];
        $this->assertSame([[['text' => __('portal.telegram_status_button')]]], $last['reply_markup']['keyboard']);
        $this->dispatch($this->callbackPayload('ta:status'));
        $this->dispatch($this->callbackPayload('ta:home'));
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        foreach (['/sites', '/site 1', '/site secret', '/ftp', '/hostings', '/hosting', '/filezilla 1', '/filezilla secret', __('portal.telegram_sites_button'), __('portal.telegram_ftp_button'), __('portal.telegram_hostings_button')] as $text) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($this->command($text));
            Http::assertSentCount(1);
            $last = Http::recorded()->last()[0];
            $this->assertSame('У вас немає дозволу на перегляд цих даних.', $last['text']);
        }
        foreach (['ta:sites', 'ta:hostings', 'ta:ftp', 'ta:site:1', 'ta:hosting:1', 'ta:ftp:1', 'ta:ftpfile:1', 'ta:page:sites:2', 'ta:page:hostings:2', 'ta:page:ftp:2'] as $data) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($this->callbackPayload($data));
            Http::assertSentCount(1);
            $last = Http::recorded()->last()[0];
            $this->assertStringEndsWith('/answerCallbackQuery', $last->url());
            $this->assertTrue($last['show_alert']);
            $this->assertSame('У вас немає дозволу на перегляд цих даних.', $last['text']);
        }
        foreach ($queries as $sql) {
            $this->assertDoesNotMatchRegularExpression('/\b(sites|ftp_accounts|hostings|hosting_accounts)\b/i', $sql);
        }
    }

    public function test_access_use_is_role_independent_but_active_approval_and_revocation_still_apply(): void
    {
        foreach (['admin', 'pm', 'developer', 'manager', 'custom'] as $role) {
            $user = $this->portalUser($role);
            $this->assertTrue($user->canPortal('access.use'));
            $token = app(AccessLinkService::class)->issue($user);
            $this->assertNotNull(app(AccessLinkService::class)->consume($token, (string) (2000 + $user->id), null));
            $this->assertNull(app(AccessLinkService::class)->consume($token, (string) (2000 + $user->id), null));
            $user->forceFill(['telegram_access_revoked_at' => now()])->save();
            $this->assertFalse($user->canUseAccessBot());
        }
        $user = $this->portalUser('manager', 'active', ['role_id' => null]);
        $this->assertTrue($user->canPortal('access.use'));
        $user->forceFill(['is_active' => false])->save();
        $this->assertFalse($user->canPortal('access.use'));
        $user->forceFill(['is_active' => true, 'approval_status' => 'pending'])->save();
        $this->assertFalse($user->canPortal('access.use'));
    }

    public function test_site_card_does_not_load_or_reveal_nested_access_without_permissions(): void
    {
        $site = $this->site(['admin_password' => Crypt::encryptString('SITE_SECRET')]);
        $hosting = Hosting::create(['name' => 'Hidden hosting']);
        $account = HostingAccount::create(['hosting_id' => $hosting->id, 'title' => 'Hidden account', 'password' => Crypt::encryptString('HOST_SECRET')]);
        $ftp = FtpAccount::create(['host' => 'hidden.example.com', 'password' => Crypt::encryptString('FTP_SECRET')]);
        $site->hostingAccounts()->attach($account->id);
        $site->ftpAccounts()->attach($ftp->id);
        $user = \Mockery::mock(\App\Models\User::class)->makePartial();
        $user->shouldReceive('canPortal')->andReturnUsing(fn ($ability) => in_array($ability, ['access.use', 'sites.read'], true));
        $user->shouldReceive('telegramIsLinked')->andReturn(true);
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        Http::fake(['*' => Http::response(['ok' => true])]);
        $handler = app(\App\Modules\TelegramAccess\Services\AccessUpdateHandler::class);
        $method = new \ReflectionMethod($handler, 'handleCommandText');
        $method->invoke($handler, $user, 'site', (string) $site->id, app(\App\Modules\TelegramAccess\Services\TelegramBotService::class), '1001', []);
        $text = Http::recorded()->last()[0]['text'];
        $this->assertStringContainsString('SITE_SECRET', $text);
        $this->assertStringNotContainsString('HOST_SECRET', $text);
        $this->assertStringNotContainsString('FTP_SECRET', $text);
        foreach ($queries as $sql) {
            $this->assertDoesNotMatchRegularExpression('/\b(ftp_accounts|hostings|hosting_accounts)\b/i', $sql);
        }
    }

    public function test_admin_can_revoke_and_restore_manager_bot_access(): void
    {
        $manager = $this->portalUser('manager', 'active', ['telegram_chat_id' => '1001', 'telegram_verified_at' => now()]);
        $this->actingAs($this->portalUser('admin'))->post('/portal/users/'.$manager->id.'/telegram/revoke')->assertRedirect();
        $manager->refresh();
        $this->assertNull($manager->telegram_chat_id);
        $this->assertNull($manager->telegram_verified_at);
        $this->assertFalse($manager->canUseAccessBot());
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->dispatch($this->callbackPayload('ta:site:1'));
        $this->assertStringContainsString('Ви не маєте доступу', Http::recorded()->last()[0]['text']);
        $this->post('/portal/users/'.$manager->id.'/telegram/approve')->assertRedirect();
        $this->assertTrue($manager->fresh()->canUseAccessBot());
    }

    public static function technicalRoles(): array
    {
        return [['admin'], ['pm'], ['developer']];
    }

    /** @dataProvider technicalRoles */
    public function test_technical_roles_keep_commands_callbacks_exports_and_menu(string $role): void
    {
        $this->portalUser($role, 'active', ['telegram_chat_id' => '1001', 'telegram_verified_at' => now()]);
        $site = $this->site(['admin_password' => Crypt::encryptString('SITE_SECRET')]);
        $hosting = Hosting::create(['name' => 'Hosting fixture', 'provider' => 'Test']);
        $account = HostingAccount::create(['hosting_id' => $hosting->id, 'title' => 'Account', 'login' => 'login', 'password' => Crypt::encryptString('HOST_SECRET'), 'ssh_password' => Crypt::encryptString('SSH_SECRET')]);
        $ftp = FtpAccount::create(['site_id' => $site->id, 'host' => 'ftp.example.com', 'login' => 'ftp', 'password' => Crypt::encryptString('FTP_SECRET')]);
        $site->hostingAccounts()->attach($account->id);
        $site->ftpAccounts()->attach($ftp->id);
        Http::fake(['*' => Http::response(['ok' => true])]);
        $this->dispatch($this->command('/menu'));
        $this->assertCount(4, array_merge(...Http::recorded()->last()[0]['reply_markup']['keyboard']));
        foreach (['/sites', '/hostings', '/hosting', '/ftp'] as $text) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($this->command($text));
            $this->assertArrayHasKey('inline_keyboard', Http::recorded()->last()[0]['reply_markup']);
        }
        foreach (['ta:sites', 'ta:hostings', 'ta:ftp', 'ta:page:sites:2', 'ta:page:hostings:2', 'ta:page:ftp:2'] as $data) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($this->callbackPayload($data));
            Http::assertSentCount(2);
            $this->assertArrayHasKey('inline_keyboard', Http::recorded()->last()[0]['reply_markup']);
        }
        foreach ([$this->command('/site '.$site->id), $this->command('/site Test site'), $this->callbackPayload('ta:site:'.$site->id)] as $payload) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($payload);
            $text = Http::recorded()->last()[0]['text'];
            foreach (['SITE_SECRET', 'HOST_SECRET', 'SSH_SECRET', 'FTP_SECRET'] as $secret) {
                $this->assertStringContainsString($secret, $text);
            }
        }
        foreach (['ta:hosting:'.$hosting->id => 'HOST_SECRET', 'ta:ftp:'.$ftp->id => 'FTP_SECRET'] as $data => $secret) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($this->callbackPayload($data));
            $this->assertStringContainsString($secret, Http::recorded()->last()[0]['text']);
        }
        foreach ([$this->command('/filezilla '.$ftp->id), $this->command('/filezilla ftp.example.com'), $this->callbackPayload('ta:ftpfile:'.$ftp->id)] as $payload) {
            Http::fake(['*' => Http::response(['ok' => true])]);
            $this->dispatch($payload);
            $last = Http::recorded()->last()[0];
            $this->assertStringEndsWith('/sendDocument', $last->url());
            $this->assertStringContainsString('FTP_SECRET', $last->body());
        }
    }
}