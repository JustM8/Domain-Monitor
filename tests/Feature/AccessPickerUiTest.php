<?php
namespace Tests\Feature;

use App\Modules\Ftp\Models\FtpAccount;
use App\Modules\Hosting\Models\{Hosting,HostingAccount};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class AccessPickerUiTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    public function test_picker_retains_validation_selection_and_native_fallback_without_changing_associations(): void
    {
        $one=$this->site(['name'=>'First site']);$two=$this->site(['name'=>'Second site']);
        $ftp=FtpAccount::create(['host'=>'ftp.example.test','requires_ip_access'=>true,'password'=>Crypt::encryptString('synthetic-only')]);
        $ftp->sites()->attach($one->id);
        $this->actingAs($this->portalUser('developer'));
        $this->from('/portal/ftp/'.$ftp->id.'/edit')->put('/portal/ftp/'.$ftp->id,[
            'host'=>'','site_ids'=>[$two->id],
        ])->assertSessionHasErrors('host');
        $response=$this->get('/portal/ftp/'.$ftp->id.'/edit')->assertOk();
        $dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());$x=new \DOMXPath($dom);
        $this->assertSame(1,$x->query('//select[@name="site_ids[]" and @multiple]')->length);
        $this->assertSame(1,$x->query('//select[@name="site_ids[]"]/option[@selected and @value="'.$two->id.'"]')->length);
        $this->assertSame(1,$x->query('//input[@name="host" and @aria-invalid="true"]')->length);
        $this->assertSame(1,$x->query('//input[@name="password" and @type="password" and @value=""]')->length);
        $this->assertSame(1,$x->query('//input[@name="requires_ip_access" and not(@checked)]')->length);
        $this->assertTrue($ftp->fresh()->requires_ip_access);
        $this->assertSame([$one->id],$ftp->fresh()->sites->modelKeys());
        $this->assertSame('synthetic-only',$ftp->fresh()->decryptedPassword());
    }

    public function test_readonly_picker_and_credential_views_keep_permissions_and_secret_free_lists(): void
    {
        $site=$this->site();$hosting=Hosting::create(['name'=>'Demo hosting']);
        $account=HostingAccount::create(['hosting_id'=>$hosting->id,'title'=>'Demo','password'=>Crypt::encryptString('synthetic-only'),'ssh_password'=>Crypt::encryptString('synthetic-ssh')]);
        $account->sites()->attach($site->id);
        $ftp=FtpAccount::create(['host'=>'ftp.example.test','password'=>Crypt::encryptString('synthetic-only')]);
        $this->actingAs($this->portalUser('pm'));
        foreach(['/portal/hosting-accounts/'.$account->id.'/edit','/portal/ftp/'.$ftp->id.'/edit','/portal/hosting/'.$hosting->id.'/edit'] as $path){
            $response=$this->get($path)->assertOk()->assertSee('Перегляд без редагування');
            $dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());$x=new \DOMXPath($dom);
            $this->assertSame(0,$x->query('//form[@id="access-edit-form"]//button[not(@type) or @type="submit"]')->length);
            foreach($x->query('//select[@name="site_ids[]"]') as $select)$this->assertTrue($select->hasAttribute('disabled'));
        }
        foreach(['/portal/ftp','/portal/hosting','/portal/hosting-accounts'] as $path)$this->get($path)->assertOk()->assertDontSee('synthetic-only')->assertDontSee('synthetic-ssh');
    }
}
