<?php
namespace Tests\Feature;
use App\Logging\RedactSecrets;
use App\Models\{User,Signal,Publication,Destination};
use App\Services\{PublishingService,TelegramSender};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,Hash};
use Monolog\{LogRecord,Level};
use Tests\TestCase;
class SafetyEdgesTest extends TestCase {
    use RefreshDatabase;
    public function test_log_processor_masks_secret_urls_and_nested_context(): void {
        config(['market.telegram_token'=>'fixture-secret']);
        $record=new LogRecord(new \DateTimeImmutable,'test',Level::Error,'https://api.telegram.org/botfixture-secret/sendMessage',['nested'=>['token'=>'fixture-secret'],'exception'=>new \RuntimeException('fixture-secret')]);
        $clean=(new RedactSecrets)->process($record);
        $this->assertStringNotContainsString('fixture-secret',json_encode($clean));
        $this->assertStringContainsString('[REDACTED]',json_encode($clean));
    }
    public function test_failed_login_is_throttled_and_logout_revokes_session(): void {
        $u=User::factory()->create(['password'=>Hash::make('sample-only-password')]);
        for($i=0;$i<6;$i++) $this->post('/login',['email'=>$u->email,'password'=>'bad'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($u)->post('/logout')->assertRedirect('/'); $this->assertGuest();
    }
    public function test_csrf_is_enforced_outside_testing_environment(): void {
        $this->app['env']='local';
        $this->post('/locale',['locale'=>'en'])->assertStatus(419);
    }
    public function test_public_telegram_channels_are_blocked(): void {
        config(['market.test_enabled'=>true,'market.telegram_token'=>'fixture-only','market.test_chat_ids'=>['-100123']]);
        $d=Destination::create(['name'=>'Fixture','mode'=>'test','scope'=>'admin','chat_id'=>'-100123','enabled'=>true]);
        Http::preventStrayRequests();
        Http::fakeSequence()->push(['ok'=>true,'result'=>['id'=>12]])->push(['ok'=>true,'result'=>['id'=>-100123,'type'=>'channel','username'=>'public-fixture']]);
        $r=app(TelegramSender::class)->send($d,'fixture');
        $this->assertSame('private_channel_required',$r['error_code']);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
    }
    public function test_interrupted_sender_recovery_flags_review_and_never_resends(): void {
        $u=User::factory()->create(['role'=>'owner']);
        $d=Destination::create(['name'=>'Mock','mode'=>'mock','scope'=>'admin','chat_id'=>'mock','enabled'=>true]);
        $s=Signal::create(['user_id'=>$u->id,'direction'=>'buy','entry_low'=>2600,'stop_loss'=>2590,'targets'=>[2610],'analysis'=>'Sample','signal_at'=>now(),'sample'=>true]);
        $p=app(PublishingService::class)->preview('signal',$s->id,$d,$u);
        $p->update(['status'=>'sending','approved_by'=>$u->id,'approved_at'=>now(),'attempts'=>1,'updated_at'=>now()->subMinutes(2)]);
        $this->artisan('publications:recover')->assertExitCode(0);
        $this->assertSame('unknown',$p->fresh()->status);
        app(PublishingService::class)->send($p,$u); $this->assertSame(1,$p->fresh()->attempts);
    }
    public function test_destination_identity_cannot_change_after_preview(): void {
        $u=User::factory()->create(); $d=Destination::create(['name'=>'Mock','mode'=>'mock','scope'=>'admin','chat_id'=>'mock','enabled'=>true]);
        app(PublishingService::class)->preview('recap',0,$d,$u,'2026-12-04');
        $this->expectException(\LogicException::class); $d->update(['chat_id'=>'different-destination']);
    }
}
