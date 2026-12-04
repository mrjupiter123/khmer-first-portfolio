<?php

namespace Tests\Feature;

use App\Models\{Article,AuditEvent,ClosedTrade,Destination,Publication,Setting,Signal,User};
use App\Services\{PublishingService,TelegramSender};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductionTelegramTest extends TestCase {
    use RefreshDatabase;

    private const CHAT_ID = '-1005995187731';
    private User $owner;
    private User $editor;
    private Destination $destination;

    protected function setUp(): void {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'market.production_enabled'=>false,
            'market.production_chat_id'=>self::CHAT_ID,
            'market.telegram_token'=>'fixture-production-token-not-real',
            'market.test_enabled'=>false,
        ]);
        $this->owner=User::factory()->create(['role'=>'owner']);
        $this->editor=User::factory()->create(['role'=>'editor']);
        $this->destination=Destination::where('chat_id',self::CHAT_ID)->firstOrFail();
        if (getenv('EXPECTED_DB_DRIVER')) $this->assertSame('mysql',\Illuminate\Support\Facades\DB::connection()->getDriverName());
    }

    private function enableProduction(): void {
        config(['market.production_enabled'=>true]);
        $this->actingAs($this->owner)->post('/dashboard/settings/production',[
            'enabled'=>1,'approval_note'=>'Fixture owner activation, not a real authorization.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->destination->refresh();
    }

    private function articlePublication(): Publication {
        $a=Article::create([
            'category'=>'news','title_km'=>'ព័ត៌មានគំរូ','title_en'=>'Sample production news',
            'body_km'=>'អត្ថបទគំរូ','body_en'=>'Fake test content only.',
            'sample'=>true,'published'=>false,'source_url'=>'https://example.com/source',
        ]);
        return app(PublishingService::class)->preview('article',$a->id,$this->destination,$this->editor);
    }

    private function signal(): Signal {
        return Signal::create([
            'user_id'=>$this->editor->id,'direction'=>'buy','entry_low'=>2600,'stop_loss'=>2590,
            'targets'=>[2620],'analysis'=>'Sample fixture signal.','signal_at'=>'2026-12-04 02:00:00',
            'status'=>'draft','sample'=>true,
        ]);
    }

    private function fakeApi(bool $canPost=true,string $memberStatus='administrator',?array $chat=null, string $delivery='success'): void {
        Http::fake(function($request) use ($canPost,$memberStatus,$chat,$delivery) {
            if (str_ends_with($request->url(),'/getMe')) return Http::response(['ok'=>true,'result'=>['id'=>123]]);
            if (str_ends_with($request->url(),'/getChat')) return Http::response(['ok'=>true,'result'=>$chat ?? ['id'=>(int)self::CHAT_ID,'type'=>'channel','username'=>'fixture_public_channel']]);
            if (str_ends_with($request->url(),'/getChatMember')) return Http::response(['ok'=>true,'result'=>['status'=>$memberStatus,'can_post_messages'=>$canPost]]);
            if (str_ends_with($request->url(),'/sendMessage')) {
                if ($delivery==='timeout') throw new ConnectionException('Fake timeout; never log fixture-production-token-not-real');
                if ($delivery==='server_error') return Http::response(['ok'=>false],500);
                if ($delivery==='malformed') return Http::response('not-json');
                return Http::response(['ok'=>true,'result'=>['message_id'=>9876]]);
            }
            throw new \LogicException('Unexpected Telegram method.');
        });
    }

    public function test_migration_prepares_disabled_named_channel_and_no_network_calls(): void {
        $this->assertSame('Jupiter Daily Signal',$this->destination->name);
        $this->assertSame('production',$this->destination->mode);
        $this->assertSame('public',$this->destination->scope);
        $this->assertFalse($this->destination->enabled);
        $this->actingAs($this->owner)->get('/dashboard/settings')->assertOk()->assertSee(self::CHAT_ID)->assertSee('Jupiter Daily Signal');
        $this->post('/dashboard/settings/production',['enabled'=>1,'approval_note'=>'Fixture activation'])->assertUnprocessable();
        $this->assertFalse($this->destination->fresh()->enabled);
        $this->assertSame('destination_blocked',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        Http::assertNothingSent();
    }

    public function test_only_owner_can_activate_or_deactivate_and_activation_is_audited(): void {
        config(['market.production_enabled'=>true]);
        $this->post('/dashboard/settings/production',['enabled'=>1])->assertRedirect('/login');
        $this->actingAs($this->editor)->post('/dashboard/settings/production',['enabled'=>1,'approval_note'=>'Unauthorized'])->assertForbidden();
        $this->actingAs($this->owner)->post('/dashboard/settings/production',['enabled'=>1])->assertSessionHasErrors('approval_note');
        $this->enableProduction();
        $this->assertTrue($this->destination->enabled);
        $this->assertDatabaseHas('audit_events',['user_id'=>$this->owner->id,'action'=>'production_enabled','subject'=>'destination:'.$this->destination->id]);
        $this->actingAs($this->editor)->post('/dashboard/settings/production',['enabled'=>0])->assertForbidden();
        // The owner's off switch must also work after the server flag is switched off.
        config(['market.production_enabled'=>false]);
        $this->actingAs($this->owner)->post('/dashboard/settings/production',['enabled'=>0])->assertRedirect();
        $this->assertFalse($this->destination->fresh()->enabled);
        $this->assertDatabaseHas('audit_events',['user_id'=>$this->owner->id,'action'=>'production_disabled']);
        Http::assertNothingSent();
    }

    public function test_server_flag_alone_cannot_send(): void {
        config(['market.production_enabled'=>true]);
        $this->assertSame('destination_blocked',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        Http::assertNothingSent();
    }

    public function test_exact_preview_owner_approval_and_duplicate_send_protection(): void {
        $this->enableProduction(); $this->fakeApi();
        $p=$this->articlePublication();
        $this->actingAs($this->editor)->withSession(['locale'=>'en'])->get('/dashboard/publications/'.$p->id)
            ->assertOk()->assertSee('Jupiter Daily Signal')->assertSee(self::CHAT_ID)->assertSee('Sample production news')->assertSee('production');
        $this->post('/dashboard/publications/'.$p->id.'/approve')->assertForbidden();
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertForbidden();
        $this->actingAs($this->owner)->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
        Http::assertNothingSent(); // Preview alone is never authorization to post.
        $this->post('/dashboard/publications/'.$p->id.'/approve')->assertRedirect();
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
        $this->assertSame('sent',$p->fresh()->status);
        $this->assertSame('9876',$p->fresh()->message_id);
        $this->assertSame(1,$p->fresh()->attempts);
        $this->assertSame($this->owner->id,$p->fresh()->approved_by);
        $this->assertSame($this->owner->id,$p->fresh()->sent_by);
        $this->assertDatabaseHas('audit_events',['user_id'=>$this->owner->id,'action'=>'sent','subject'=>'publication:'.$p->id]);
        Http::assertSent(fn($r)=>str_ends_with($r->url(),'/sendMessage') && $r['text']===$p->content && $r['chat_id']===self::CHAT_ID);
        Http::assertSentCount(4); // One preflight and one send, despite the repeated click.
    }

    public function test_signal_and_performance_compliance_gates_remain_independent(): void {
        $this->enableProduction(); $s=$this->signal();
        $signal=['source_type'=>'signal','source_id'=>$s->id,'destination_id'=>$this->destination->id];
        $recap=['source_type'=>'recap','source_id'=>0,'date'=>'2026-12-04','destination_id'=>$this->destination->id];
        $this->post('/dashboard/preview',$signal)->assertForbidden();
        $this->post('/dashboard/preview',$recap)->assertForbidden();
        $this->assertDatabaseCount('publications',0);
        Setting::create(['key'=>'public_signals','enabled'=>true]);
        $this->post('/dashboard/preview',$signal)->assertRedirect();
        $this->post('/dashboard/preview',$recap)->assertForbidden();
        $p=Publication::first();
        app(PublishingService::class)->approve($p,$this->owner);
        Setting::where('key','public_signals')->update(['enabled'=>false]);
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertForbidden();
        Setting::create(['key'=>'public_performance','enabled'=>true]);
        $this->post('/dashboard/preview',$recap)->assertRedirect();
        $this->assertFalse(Setting::enabled('public_signals'));
        Http::assertNothingSent();
    }

    public function test_owner_and_server_off_switches_block_already_approved_posts(): void {
        $this->enableProduction(); $p=$this->articlePublication();
        app(PublishingService::class)->approve($p,$this->owner);
        $this->post('/dashboard/settings/production',['enabled'=>0])->assertRedirect();
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertUnprocessable();
        $this->enableProduction();
        config(['market.production_enabled'=>false]);
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertUnprocessable();
        $this->assertSame(0,$p->fresh()->attempts);
        Http::assertNothingSent();
    }

    public function test_channel_id_type_and_scope_cannot_bypass_production_allowlist(): void {
        $this->enableProduction();
        config(['market.production_chat_id'=>'-1001111111']);
        $this->assertSame('destination_blocked',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        config(['market.production_chat_id'=>self::CHAT_ID]);
        $this->destination->update(['scope'=>'admin']);
        $this->assertSame('destination_blocked',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        Http::assertNothingSent();
    }

    public function test_bot_without_post_messages_permission_never_sends(): void {
        $this->enableProduction(); $this->fakeApi(canPost:false);
        $p=$this->articlePublication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('posting_permission_required',$p->fresh()->error_code);
        $this->assertSame('failed',$p->fresh()->status);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
    }

    public function test_bot_must_be_a_channel_administrator(): void {
        $this->enableProduction(); $this->fakeApi(memberStatus:'member');
        $this->assertSame('posting_permission_required',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
    }

    public function test_channel_identity_is_checked_before_posting(): void {
        $this->enableProduction(); $this->fakeApi(chat:['id'=>-1001111111,'type'=>'channel']);
        $this->assertSame('channel_required',app(TelegramSender::class)->send($this->destination,'sample')['error_code']);
        Http::assertSentCount(2);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
    }

    public function test_timeouts_require_review_and_never_retry(): void {
        $this->enableProduction(); $this->fakeApi(delivery:'timeout');
        $p=$this->articlePublication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner);
        $svc->send($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('unknown',$p->fresh()->status);
        $this->assertSame(1,$p->fresh()->attempts);
        $this->actingAs($this->owner)->get('/dashboard/publications/'.$p->id)->assertOk()->assertDontSee('fixture-production-token-not-real');
    }

    public function test_server_errors_and_malformed_delivery_responses_stay_unknown(): void {
        $this->enableProduction();
        foreach (['server_error','malformed'] as $delivery) {
            Http::swap(new \Illuminate\Http\Client\Factory); Http::preventStrayRequests();
            $this->fakeApi(delivery:$delivery);
            $p=$this->articlePublication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner);
            $svc->send($p,$this->owner); $svc->send($p,$this->owner);
            $this->assertSame('unknown',$p->fresh()->status); $this->assertSame(1,$p->fresh()->attempts);
        }
    }

    public function test_realized_account_pnl_remains_private_in_public_recap(): void {
        $this->enableProduction(); Setting::create(['key'=>'public_performance','enabled'=>true]);
        ClosedTrade::create([
            'user_id'=>$this->owner->id,'reference'=>'PRIVATE-TRADE-FIXTURE','account_type'=>'live','currency'=>'USD',
            'gross'=>'98765.4321','commission'=>'2','fees'=>'3','swap'=>'-1','closed_at'=>'2026-12-04 02:00:00',
            'notes'=>'PRIVATE-ACCOUNT-NOTE','sample'=>false,
        ]);
        $p=app(PublishingService::class)->preview('recap',0,$this->destination,$this->owner,'2026-12-04');
        $this->assertStringNotContainsString('98765',$p->content);
        $this->assertStringNotContainsString('PRIVATE-TRADE-FIXTURE',$p->content);
        $this->assertStringNotContainsString('PRIVATE-ACCOUNT-NOTE',$p->content);
        $this->fakeApi(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        Http::assertSent(fn($r)=>str_ends_with($r->url(),'/sendMessage') && $r['text']===$p->content);
    }

    public function test_private_test_rules_still_reject_public_channels_even_with_production_on(): void {
        $this->enableProduction();
        config(['market.test_enabled'=>true,'market.test_chat_ids'=>['-1002222222']]);
        $d=Destination::create(['name'=>'Private fixture','mode'=>'test','scope'=>'admin','chat_id'=>'-1002222222','enabled'=>true]);
        $this->fakeApi(chat:['id'=>-1002222222,'type'=>'channel','username'=>'fixture_public_channel']);
        $this->assertSame('private_channel_required',app(TelegramSender::class)->send($d,'sample')['error_code']);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
    }

    public function test_test_setup_command_cannot_convert_the_production_destination(): void {
        config(['market.test_chat_ids'=>[self::CHAT_ID]]);
        $this->artisan('telegram:allow-test',['chat_id'=>self::CHAT_ID])->assertExitCode(1);
        $this->assertSame('production',$this->destination->fresh()->mode);
        $this->assertFalse($this->destination->fresh()->enabled);
        Http::assertNothingSent();
    }

    public function test_public_signal_gate_is_rechecked_at_approval_and_covers_corrections(): void {
        $this->enableProduction(); $s=$this->signal();
        $gate=Setting::create(['key'=>'public_signals','enabled'=>true]);
        $p=app(PublishingService::class)->preview('signal',$s->id,$this->destination,$this->editor);
        $c=$s->corrections()->create(['user_id'=>$this->editor->id,'text'=>'Sample correction to the original analysis.']);
        $gate->update(['enabled'=>false]);
        $this->post('/dashboard/publications/'.$p->id.'/approve')->assertForbidden();
        $this->post('/dashboard/preview',['source_type'=>'correction','source_id'=>$c->id,'destination_id'=>$this->destination->id])->assertForbidden();
        $this->assertNull($p->fresh()->approved_by);
        Http::assertNothingSent();
    }

    public function test_sourced_price_can_publish_without_signal_or_performance_approval(): void {
        $this->enableProduction();
        $price=\App\Models\Price::create(['instrument'=>'XAU/USD','value'=>'2600','unit'=>'USD / troy oz','source'=>'Sample fixture',
            'source_url'=>'https://example.com/price','observed_at'=>'2026-12-04 02:00:00','kind'=>'previous_close','sample'=>true,'published'=>false]);
        $p=app(PublishingService::class)->preview('price',$price->id,$this->destination,$this->editor);
        $this->assertStringContainsString('https://example.com/price',$p->content);
        $this->assertStringContainsString('previous_close',$p->content);
        $this->fakeApi(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('sent',$p->fresh()->status);
        $this->assertFalse(Setting::enabled('public_signals')); $this->assertFalse(Setting::enabled('public_performance'));
    }

    public function test_migration_preserves_an_existing_private_test_destination(): void {
        \Illuminate\Support\Facades\DB::table('destinations')->where('id',$this->destination->id)->delete();
        $test=Destination::create(['name'=>'Existing private test','mode'=>'test','scope'=>'admin','chat_id'=>self::CHAT_ID,'enabled'=>true]);
        $migration=require database_path('migrations/2026_12_04_000002_prepare_production_telegram_destination.php');
        $migration->up();
        $this->assertSame('test',$test->fresh()->mode);
        $this->assertSame('admin',$test->fresh()->scope);
        $this->assertSame('Existing private test',$test->fresh()->name);
        Http::assertNothingSent();
    }
}
