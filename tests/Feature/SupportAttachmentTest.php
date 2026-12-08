<?php
namespace Tests\Feature;

use App\Modules\TelegramSupport\Models\{SupportClient, SupportMessage, SupportTicket};
use App\Modules\TelegramSupport\Services\SupportAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\{Http,Log};
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class SupportAttachmentTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;
    private const TOKEN='123456:STAGE61_TEST_ONLY';
    private const PNG='iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh9sAAAAASUVORK5CYII=';

    private function fakeResponses(mixed $responses): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake($responses);
    }

    private function fixture(array $attachment=[]): array
    {
        config(['telegram_support.bot_token'=>self::TOKEN]);
        $id=SupportClient::count()+100;
        $client=SupportClient::create(['telegram_user_id'=>(string)$id,'telegram_chat_id'=>(string)$id,'full_name'=>'Synthetic client']);
        $ticket=SupportTicket::create(['support_client_id'=>$client->id,'number'=>'TEST-'.$id,'number_in_session'=>1,'subject'=>'Synthetic request','type'=>'error','status'=>'new']);
        $message=SupportMessage::create(['support_ticket_id'=>$ticket->id,'direction'=>'client','body'=>'Synthetic message','payload'=>['attachment'=>$attachment+['file_id'=>'synthetic-id','file_name'=>'demo.png','type'=>'document','mime_type'=>'image/png']]]);
        return [$ticket,$message,route('portal.support.attachment',[$ticket,$message])];
    }

    private function fakeFile(string $body, array $metadata=[], array $headers=[]): void
    {
        $this->fakeResponses(function($request) use($body,$metadata,$headers){
            if($request->url()==='https://api.telegram.org/bot'.self::TOKEN.'/getFile')return Http::response(['ok'=>true,'result'=>$metadata+['file_path'=>'documents/file_1.bin','file_size'=>strlen($body)]]);
            if($request->url()==='https://api.telegram.org/file/bot'.self::TOKEN.'/documents/file_1.bin')return Http::response($body,200,$headers);
            throw new \RuntimeException('Unexpected test destination');
        });
    }

    public function test_authorization_and_ticket_membership_are_checked_before_telegram(): void
    {
        [$ticket,$message,$url]=$this->fixture();
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->portalUser('developer'))->get($url)->assertForbidden();
        $this->actingAs($this->portalUser('admin','blocked'))->get($url)->assertRedirect();
        [$other]=$this->fixture();
        $this->actingAs($this->portalUser('admin'))->get(route('portal.support.attachment',[$other,$message]))->assertNotFound();
        Http::assertNothingSent();
        foreach(['admin','pm','manager'] as $role){
            $this->fakeFile(base64_decode(self::PNG));
            $response=$this->actingAs($this->portalUser($role))->get($url)->assertOk()->assertHeader('Content-Type','image/png')->assertHeader('X-Content-Type-Options','nosniff');
            $this->assertSame(base64_decode(self::PNG),$response->streamedContent());
        }
    }

    public function test_inline_pdf_download_headers_fresh_resolution_and_no_token_in_views(): void
    {
        [$ticket,$message,$url]=$this->fixture(['file_name'=>'Налаштування.pdf','mime_type'=>'application/pdf']);
        $body="%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF";
        $this->fakeFile($body);
        $this->actingAs($this->portalUser());
        $response=$this->get($url)->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->assertStringContainsString("default-src 'none'",$response->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('sandbox',$response->headers->get('Content-Security-Policy'));
        $this->assertSame($body,$response->streamedContent());
        $response=$this->get($url.'?download=1&url=https://untrusted.example.test/file')->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox',$response->headers->get('Content-Security-Policy'));
        $this->assertSame($body,$response->streamedContent());
        Http::assertSentCount(4); // getFile is resolved afresh for each explicit request.
        Http::assertNotSent(fn($request)=>str_contains($request->url(),'untrusted.example'));
        $this->get(route('portal.support.show',$ticket))->assertOk()->assertSee('Відкрити файл')->assertDontSee(self::TOKEN)->assertDontSee('api.telegram.org')->assertDontSee('synthetic-id');
    }

    public function test_html_and_svg_mime_spoofing_force_download_and_sanitize_filename(): void
    {
        foreach(['<html><script>alert(1)</script></html>','<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'] as $body){
            [,, $url]=$this->fixture(['file_name'=>"../bad\r\nInjected: header.png",'mime_type'=>'image/png']);
            $this->fakeFile($body,[],['Content-Type'=>'image/png']);
            $response=$this->actingAs($this->portalUser())->get($url)->assertOk()->assertHeader('Content-Type','application/octet-stream');
            $header=$response->headers->get('Content-Disposition');
            $this->assertStringStartsWith('attachment;',$header);
            $this->assertStringNotContainsString("\r",$header);$this->assertStringNotContainsString("\n",$header);
            $this->assertSame($body,$response->streamedContent());
        }
    }

    public function test_missing_file_id_and_missing_bot_config_do_not_make_api_requests(): void
    {
        [$ticket,$message,$url]=$this->fixture(['file_id'=>null]);
        $this->actingAs($this->portalUser())->get($url)->assertNotFound()->assertSee('file_id')->assertDontSee(self::TOKEN);
        $message->update(['payload'=>['attachment'=>['file_id'=>'synthetic-id']]]);config(['telegram_support.bot_token'=>null]);
        $this->get($url)->assertStatus(503)->assertSee('налаштування Support-бота');
        Http::assertNothingSent();
    }

    public function test_unavailable_rate_limited_and_timed_out_api_responses_are_safe(): void
    {
        [,, $url]=$this->fixture();$this->actingAs($this->portalUser());Log::spy();
        foreach([[400,404],[429,503]] as [$upstream,$expected]){
            $this->fakeResponses(['*'=>Http::response(['ok'=>false,'description'=>'Sensitive upstream '.self::TOKEN],$upstream)]);
            $this->get($url)->assertStatus($expected)->assertDontSee(self::TOKEN)->assertDontSee('Sensitive upstream');
        }
        $this->fakeResponses(fn()=>throw new ConnectionException('Token URL https://api.telegram.org/bot'.self::TOKEN));
        $this->get($url)->assertStatus(504)->assertDontSee(self::TOKEN)->assertDontSee('api.telegram.org');
        Log::shouldNotHaveReceived('error');Log::shouldNotHaveReceived('warning');
    }

    public function test_external_paths_traversal_and_redirects_are_never_followed(): void
    {
        [,, $url]=$this->fixture();$this->actingAs($this->portalUser());
        foreach(['https://evil.example/file','../file','documents/../file','documents/%2e%2e/file','/tmp/file','documents\\file'] as $path){
            $this->fakeResponses(['*'=>Http::response(['ok'=>true,'result'=>['file_path'=>$path]])]);
            $this->get($url)->assertStatus(502)->assertDontSee(self::TOKEN);
            Http::assertSentCount(1);
        }
        $this->fakeResponses(['*'=>Http::response('',302,['Location'=>'https://evil.example/file'])]);
        $this->get($url)->assertNotFound();Http::assertSentCount(1);
        $this->fakeResponses(function($request){
            if(str_ends_with($request->url(),'/getFile'))return Http::response(['ok'=>true,'result'=>['file_path'=>'documents/file_1.bin']]);
            return Http::response('',302,['Location'=>'https://evil.example/file']);
        });
        $this->get($url)->assertNotFound();Http::assertSentCount(2);
    }

    public function test_sizes_are_bounded_before_headers_and_during_streaming(): void
    {
        [$ticket,$message,$url]=$this->fixture(['file_size'=>SupportAttachment::MAX_BYTES+1]);
        $this->actingAs($this->portalUser())->get($url)->assertStatus(413);Http::assertNothingSent();
        $message->update(['payload'=>['attachment'=>['file_id'=>'synthetic-id']]]);
        $this->fakeResponses(['*'=>Http::response(['ok'=>true,'result'=>['file_path'=>'documents/file_1.bin','file_size'=>SupportAttachment::MAX_BYTES+1]])]);
        $this->get($url)->assertStatus(413);Http::assertSentCount(1);
        $this->fakeFile('abc',['file_size'=>3],['Content-Length'=>(string)(SupportAttachment::MAX_BYTES+1)]);
        $this->get($url)->assertStatus(413);
        $this->fakeFile(str_repeat('x',SupportAttachment::MAX_BYTES+1),['file_size'=>null]);
        $this->get($url)->assertStatus(413)->assertDontSee(self::TOKEN);
    }

    public function test_partial_empty_and_failed_downloads_do_not_send_broken_files(): void
    {
        [,, $url]=$this->fixture();$this->actingAs($this->portalUser());
        $this->fakeFile('abc',['file_size'=>15]);$this->get($url)->assertStatus(502)->assertSee('повністю');
        $this->fakeFile('');$this->get($url)->assertNotFound()->assertSee('порожній');
        $this->fakeResponses(['*'=>function($request){
            if(str_ends_with($request->url(),'/getFile'))return Http::response(['ok'=>true,'result'=>['file_path'=>'documents/file_1.bin']]);
            throw new ConnectionException('Token '.self::TOKEN);
        }]);
        $this->get($url)->assertStatus(504)->assertDontSee(self::TOKEN);
    }

    public function test_preview_uses_first_client_message_and_escapes_full_text_and_rating(): void
    {
        $this->withoutExceptionHandling();
        [$ticket,$message]=$this->fixture();
        $message->update(['body'=>str_repeat("First client paragraph\n\n",40).'<b>literal HTML</b>']);
        $ticket->update(['customer_rating'=>0,'customer_rating_comment'=>"Full comment\n<script>literal</script>",'closed_at'=>$ticket->created_at->copy()->addHours(49)]);
        SupportMessage::create(['support_ticket_id'=>$ticket->id,'direction'=>'staff','body'=>'Last staff message must not replace first preview']);
        $response=$this->actingAs($this->portalUser())->get('/portal/support')->assertOk();
        $response->assertSee('&lt;b&gt;literal HTML&lt;/b&gt;',false)->assertSee('&lt;script&gt;literal&lt;/script&gt;',false)->assertSee('49:00:00');
        $response->assertDontSee('Last staff message must not replace first preview')->assertDontSee('<script>literal</script>',false);
        $this->assertStringContainsString(str_repeat("First client paragraph\n\n",40),$response->getContent());
    }

    public function test_attachment_requests_are_rate_limited_without_additional_telegram_calls(): void
    {
        [,, $url]=$this->fixture();$this->fakeFile(base64_decode(self::PNG));$this->actingAs($this->portalUser());
        for($i=0;$i<20;$i++){
            $response=$this->get($url)->assertOk();$response->streamedContent();
        }
        $this->get($url)->assertStatus(429);Http::assertSentCount(40);
    }
}
