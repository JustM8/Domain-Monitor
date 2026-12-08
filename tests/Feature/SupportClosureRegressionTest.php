<?php

namespace Tests\Feature;

use App\Modules\TelegramSupport\Models\SupportClient;
use App\Modules\TelegramSupport\Models\SupportMessage;
use App\Modules\TelegramSupport\Models\SupportSession;
use App\Modules\TelegramSupport\Models\SupportTicket;
use App\Modules\TelegramSupport\Models\SupportTopic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class SupportClosureRegressionTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    public function test_analytics_includes_reply_and_closure_actors_without_assigned_topics(): void
    {
        $replyUser = $this->portalUser('manager', 'active', ['full_name' => 'Reply Manager']);
        $closer = $this->portalUser('admin', 'active', ['full_name' => 'Admin Closer']);
        $ticket = $this->ticket();
        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'direction' => 'staff',
            'body' => 'Reply',
            'sent_by_user_id' => $replyUser->id,
            'delivery_status' => 'sent',
        ]);
        $ticket->update([
            'status' => SupportTicket::STATUS_CLOSED,
            'closed_at' => now(),
            'closed_by_user_id' => $closer->id,
        ]);

        $response = $this->actingAs($closer)->get('/portal/support/analytics')->assertOk();
        $rows = $response->viewData('byManager');
        $replyRow = $rows->firstWhere('name', 'Reply Manager');
        $closedRow = $rows->firstWhere('name', 'Admin Closer');
        $this->assertSame('Consultation', $replyRow['topics']);
        $this->assertSame(1, $replyRow['replies']);
        $this->assertSame('Consultation', $closedRow['topics']);
        $this->assertSame(1, $closedRow['closed']);
    }

    public function test_repeated_portal_close_preserves_closure_and_sends_no_duplicate_notifications(): void
    {
        config(['telegram_support.bot_token' => 'test-token']);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 55]])]);
        $firstCloser = $this->portalUser('admin');
        $secondCloser = $this->portalUser('admin');
        $ticket = $this->ticket();
        $url = '/portal/support/tickets/'.$ticket->id.'/status';

        $this->actingAs($firstCloser)->post($url, ['status' => 'closed', 'note' => 'Original'])->assertRedirect();
        $closed = $ticket->fresh();
        $closedSession = $closed->session->getRawOriginal();
        $closedAttributes = $closed->getRawOriginal();
        $this->assertSame($firstCloser->id, $closed->closed_by_user_id);
        $this->assertSame(SupportSession::STATUS_CLOSED, $closed->session->status);
        Http::assertSentCount(4);

        $this->travel(10)->minutes();
        $this->actingAs($secondCloser)->post($url, ['status' => 'closed', 'note' => 'Overwrite'])->assertRedirect();
        $this->assertSame($closedAttributes, $ticket->fresh()->getRawOriginal());
        $this->assertSame($closedSession, $ticket->fresh()->session->getRawOriginal());
        Http::assertSentCount(4);

        // Explicit reopening still permits a new closure.
        $this->post($url, ['status' => 'in_progress'])->assertRedirect();
        $this->assertFalse($ticket->fresh()->isClosed());
        $this->post($url, ['status' => 'closed', 'note' => 'Reclosed'])->assertRedirect();
        $this->assertSame($secondCloser->id, $ticket->fresh()->closed_by_user_id);
        $this->assertSame('Reclosed', $ticket->fresh()->closed_note);
        Http::assertSentCount(8);
    }

    public function test_close_button_is_enabled_for_open_and_disabled_for_closed_ticket(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->portalUser('admin'))
            ->get('/portal/support/tickets/'.$ticket->id)->assertOk()
            ->assertSee('<button class="btn btn-success" >'.__('portal.support.close').'</button>', false);

        $ticket->update(['status' => SupportTicket::STATUS_CLOSED]);
        $this->get('/portal/support/tickets/'.$ticket->id)->assertOk()
            ->assertSee('<button class="btn btn-outline-secondary" disabled>'.__('portal.support.close').'</button>', false);
    }

    private function ticket(): SupportTicket
    {
        $topic = SupportTopic::query()->where('code', 'consultation')->firstOrFail();
        $topic->update(['label' => 'Consultation']);
        $client = SupportClient::create(['telegram_user_id' => '5', 'telegram_chat_id' => '5', 'state' => 'ready']);
        $session = SupportSession::create([
            'support_client_id' => $client->id,
            'support_topic_id' => $topic->id,
            'number' => 'S-001',
            'status' => SupportSession::STATUS_OPEN,
            'telegram_chat_id' => '-100555',
            'telegram_thread_id' => 77,
        ]);

        return SupportTicket::create([
            'support_client_id' => $client->id,
            'support_session_id' => $session->id,
            'number' => 'T-001',
            'number_in_session' => 1,
            'subject' => 'Test',
            'type' => 'consultation',
            'status' => SupportTicket::STATUS_NEW,
            'description' => 'Test',
        ]);
    }
}
