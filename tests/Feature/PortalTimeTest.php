<?php

namespace Tests\Feature;

use App\Modules\Monitoring\Services\MonitorEvents;
use App\Modules\Shared\Support\PortalTime;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class PortalTimeTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    public function test_utc_is_displayed_in_kyiv_across_midnight_and_both_dst_transitions(): void
    {
        $old = date_default_timezone_get();
        date_default_timezone_set('America/Los_Angeles');
        try {
            foreach ([
                '2026-10-06 08:46:00' => '06.10.2026 11:46',
                '2026-01-06 08:46:00' => '06.01.2026 10:46',
                '2026-10-06 22:46:00' => '07.10.2026 01:46',
                '2026-03-29 00:59:00' => '29.03.2026 02:59',
                '2026-03-29 01:00:00' => '29.03.2026 04:00',
                '2026-10-25 00:59:00' => '25.10.2026 03:59',
                '2026-10-25 01:00:00' => '25.10.2026 03:00',
            ] as $utc => $expected) {
                $this->assertSame($expected, PortalTime::display($utc));
            }
            $this->assertSame('06.10.2026 11:46', PortalTime::display('2026-10-06T11:46:00+03:00'));
            $this->assertSame('empty', PortalTime::display(null, 'd.m.Y H:i', 'empty'));
        } finally {
            date_default_timezone_set($old);
        }
    }

    public function test_display_does_not_mutate_dates_or_database_values(): void
    {
        $date = Carbon::parse('2026-10-06 08:46:00', 'UTC');
        $this->assertSame('06.10.2026 11:46', PortalTime::display($date));
        $this->assertSame('2026-10-06 08:46:00', $date->toDateTimeString());
        $this->assertSame('UTC', $date->timezoneName);
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('+00:00', config('database.connections.mysql.timezone'));

        $user = $this->portalUser('admin', 'active', ['last_login_at' => $date]);
        $this->actingAs($user)->get('/portal/profile')->assertOk()->assertSee('06.10.2026 11:46');
        $this->assertSame('2026-10-06 08:46:00', $user->fresh()->getRawOriginal('last_login_at'));
    }

    public function test_portal_clock_uses_kyiv_even_on_the_next_calendar_day(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-06 22:46:00', 'UTC'));
        try {
            $this->actingAs($this->portalUser())->get('/portal/profile')
                ->assertOk()->assertSee('07.10.2026 01:46')->assertSee('Київ');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_pending_monitoring_notification_uses_kyiv_despite_old_snapshot_timezone(): void
    {
        $event = (object) [
            'type' => 'monitor_down', 'occurred_at' => '2026-10-06 08:46:00',
            'snapshot' => json_encode(['site_name' => 'Site', 'monitor_name' => 'HTTP', 'target' => 'https://example.com',
                'timezone' => 'America/New_York', 'started_at' => '2026-10-06 08:45:00']),
        ];
        $text = app(MonitorEvents::class)->message($event);
        $this->assertStringContainsString('06.10.2026 11:46:00 Europe/Kyiv', $text);
        $this->assertStringContainsString('Incident start: 06.10.2026 11:45:00', $text);
        $this->assertStringNotContainsString('America/New_York', $text);
    }

    public function test_stored_utc_dates_render_in_audit_site_history_support_and_trash(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->portalUser());
        $utc = '2026-10-06 08:46:00';
        $log = \App\Modules\Shared\Models\ActivityLog::create(['action' => 'timezone.test']);
        \Illuminate\Support\Facades\DB::table('activity_logs')->where('id', $log->id)->update(['created_at' => $utc]);
        $this->get('/portal/activity')->assertOk()->assertSee('06.10.2026 11:46:00');

        $site = $this->site();
        $revision = \App\Modules\Site\Models\SiteRevision::create(['site_id' => $site->id, 'change_type' => 'timezone.test']);
        \Illuminate\Support\Facades\DB::table('site_revisions')->where('id', $revision->id)->update(['created_at' => $utc]);
        \Illuminate\Support\Facades\DB::table('site_control_attempts')->insert(['site_id' => $site->id, 'version' => 1,
            'desired_state' => 'active', 'status' => 'confirmed', 'started_at' => '2026-10-06 08:47:00']);
        $this->get('/portal/sites/'.$site->id)->assertOk()->assertSee('06.10.2026 11:46:00')->assertSee('06.10.2026 11:47:00');

        $client = \App\Modules\TelegramSupport\Models\SupportClient::create(['telegram_user_id' => '5', 'telegram_chat_id' => '5',
            'state' => 'ready', 'last_active_at' => $utc]);
        $ticket = \App\Modules\TelegramSupport\Models\SupportTicket::create(['support_client_id' => $client->id,
            'number' => 'TZ-1', 'subject' => 'Timezone', 'type' => 'error', 'status' => 'new', 'description' => 'Timezone']);
        \Illuminate\Support\Facades\DB::table('support_tickets')->where('id', $ticket->id)->update(['created_at' => $utc]);
        $message = \App\Modules\TelegramSupport\Models\SupportMessage::create(['support_ticket_id' => $ticket->id,
            'direction' => 'client', 'body' => 'Timezone']);
        \Illuminate\Support\Facades\DB::table('support_messages')->where('id', $message->id)->update(['created_at' => $utc]);
        foreach (['/portal/support', '/portal/support/clients', '/portal/support/tickets/'.$ticket->id] as $path) {
            $this->get($path)->assertOk()->assertSee('06.10.2026 11:46');
        }

        $company = \App\Modules\Shared\Models\Company::create(['name' => 'Deleted timezone test']);
        $company->delete();
        \Illuminate\Support\Facades\DB::table('companies')->where('id', $company->id)->update(['deleted_at' => $utc]);
        $this->get('/portal/trash')->assertOk()->assertSee('06.10.2026 11:46:00');
    }
}
