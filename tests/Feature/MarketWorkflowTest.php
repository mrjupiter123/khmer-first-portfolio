<?php
namespace Tests\Feature;

use App\Models\{User,Signal,Publication,Destination,Outcome,ClosedTrade,Setting,Article,Price};
use App\Services\{PublishingService,RecapService,MarketClock};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,Hash};
use Tests\TestCase;

class MarketWorkflowTest extends TestCase {
    use RefreshDatabase;
    private User $owner;
    private User $editor;
    private Destination $destination;
    protected function setUp(): void {
        parent::setUp();
        Http::preventStrayRequests();
        if (getenv('EXPECTED_DB_DRIVER')) $this->assertSame(getenv('EXPECTED_DB_DRIVER'),\Illuminate\Support\Facades\DB::connection()->getDriverName());
        $this->owner=User::factory()->create(['role'=>'owner','password'=>Hash::make('fixture-password-only')]);
        $this->editor=User::factory()->create(['role'=>'editor']);
        $this->destination=Destination::create(['name'=>'Mock private','mode'=>'mock','scope'=>'admin','chat_id'=>'mock-admin','enabled'=>true]);
    }
    private function data(array $overrides=[]): array {
        return $overrides+['direction'=>'buy','entry_low'=>'2600','entry_high'=>'2602','stop_loss'=>'2590','targets'=>'2620,2640','analysis'=>'SAMPLE: test analysis only. Not a recommendation.','signal_at'=>'2026-12-04T09:00','status'=>'draft','sample'=>1];
    }
    private function signal(array $overrides=[]): Signal {
        return Signal::create($overrides+['user_id'=>$this->editor->id,'direction'=>'buy','entry_low'=>2600,'stop_loss'=>2590,'targets'=>[2620,2640],'analysis'=>'Sample test analysis','signal_at'=>'2026-12-04 02:00:00','status'=>'draft','sample'=>true]);
    }
    private function publication(?Signal $s=null): Publication {
        return app(PublishingService::class)->preview('signal',($s ?? $this->signal())->id,$this->destination,$this->editor);
    }
    public function test_login_to_winning_and_losing_results_and_daily_recap(): void {
        $this->post('/login',['email'=>$this->owner->email,'password'=>'fixture-password-only'])->assertRedirect('/dashboard');
        $this->get('/dashboard/signals/create')->assertOk();
        foreach (['win','loss'] as $result) {
            $this->post('/dashboard/signals',$this->data())->assertRedirect();
            $s=Signal::latest('id')->first();
            $this->get('/dashboard/signals/'.$s->id)->assertOk();
            $this->post('/dashboard/preview',['source_type'=>'signal','source_id'=>$s->id,'destination_id'=>$this->destination->id])->assertRedirect();
            $p=Publication::latest('id')->first();
            $this->get('/dashboard/publications/'.$p->id)->assertOk()->assertSee('XAU/USD')->assertSee('mock-admin');
            $this->post('/dashboard/publications/'.$p->id.'/approve')->assertRedirect();
            $this->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
            $this->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
            $this->assertSame(1,$p->fresh()->attempts);
            $this->assertStringStartsWith('mock-',$p->fresh()->message_id);
            $this->post('/dashboard/signals/'.$s->id.'/outcomes',['triggered'=>'yes','result'=>$result,'chronology_confirmed'=>1,'evidence'=>'SAMPLE time-ordered fixture confirms entry then exit.','occurred_at'=>'2026-12-04T12:00'])->assertRedirect()->assertSessionHasNoErrors();
        }
        $r=app(RecapService::class)->report('2026-12-04');
        $this->assertSame(1,$r['counts']['win']); $this->assertSame(1,$r['counts']['loss']);
        $this->get('/dashboard/recap?date=2026-12-04')->assertOk()->assertSee('Win: 1')->assertSee('Loss: 1');
        Http::assertNothingSent();
    }
    public function test_no_trade_day_has_unavailable_pnl_not_a_fabricated_zero(): void {
        $r=app(RecapService::class)->report('2026-12-05');
        $this->assertSame([],$r['totals']); $this->assertCount(0,$r['signals']);
        $this->assertStringContainsString('no-trade day',app(RecapService::class)->text('2026-12-05'));
        $this->actingAs($this->owner)->withSession(['locale'=>'en'])->get('/dashboard/recap?date=2026-12-05')->assertOk()->assertSee('P&L is unavailable');
    }
    public function test_ambiguous_tp_sl_is_unverified_and_history_is_retained(): void {
        $s=$this->signal(['status'=>'manual','original_url'=>'https://t.me/sample/123']);
        $this->actingAs($this->editor);
        $data=['triggered'=>'yes','result'=>'win','evidence'=>'Candle crosses both stop and target; order unknown.','occurred_at'=>'2026-12-04T12:00'];
        $this->post('/dashboard/signals/'.$s->id.'/outcomes',$data)->assertSessionHasErrors('result');
        $data['result']='unverified';
        $this->post('/dashboard/signals/'.$s->id.'/outcomes',$data)->assertSessionHasNoErrors();
        $this->assertSame('unverified',$s->outcomes()->first()->result);
        $this->assertSame(1,app(RecapService::class)->report('2026-12-04')['counts']['unverified']);
        $this->post('/dashboard/signals/'.$s->id.'/corrections',['text'=>'Sample correction: prior analysis contained an error.'])->assertRedirect();
        $this->assertSame('Sample test analysis',$s->fresh()->analysis);
        $this->assertCount(1,$s->corrections);
    }
    public function test_open_cancelled_untriggered_and_unverified_stay_separate(): void {
        foreach (['open'=>'yes','cancelled'=>'no','untriggered'=>'no','unverified'=>'unknown'] as $result=>$triggered) {
            $s=$this->signal(['status'=>'manual']);
            $this->actingAs($this->editor)->post('/dashboard/signals/'.$s->id.'/outcomes',compact('result','triggered')+['evidence'=>'Sample fixture documents this outcome state.','occurred_at'=>'2026-12-04T12:00'])->assertSessionHasNoErrors();
        }
        $r=app(RecapService::class)->report('2026-12-04');
        foreach (['open','cancelled','untriggered','unverified'] as $state) $this->assertSame(1,$r['counts'][$state]);
        $this->assertSame(0,$r['counts']['win']); $this->assertSame(0,$r['counts']['loss']);
    }
    public function test_manual_signal_is_logged_without_reposting(): void {
        $this->actingAs($this->editor)->post('/dashboard/signals',$this->data(['status'=>'manual','original_url'=>'https://t.me/sample/123']))->assertRedirect()->assertSessionHasNoErrors();
        $s=Signal::first();
        $this->post('/dashboard/preview',['source_type'=>'signal','source_id'=>$s->id,'destination_id'=>$this->destination->id])->assertUnprocessable();
        $this->assertDatabaseCount('publications',0); Http::assertNothingSent();
    }
    public function test_preview_and_send_are_idempotent_and_owner_only(): void {
        $s=$this->signal(); $p=$this->publication($s);
        $again=$this->publication($s); $this->assertSame($p->id,$again->id);
        $this->actingAs($this->editor)->post('/dashboard/publications/'.$p->id.'/approve')->assertForbidden();
        $this->post('/dashboard/publications/'.$p->id.'/send')->assertForbidden();
        $this->get('/dashboard/settings')->assertForbidden();
        $this->actingAs($this->owner)->post('/dashboard/publications/'.$p->id.'/send')->assertRedirect();
        $this->assertSame(0,$p->fresh()->attempts);
        app(PublishingService::class)->approve($p,$this->owner);
        app(PublishingService::class)->send($p,$this->owner); app(PublishingService::class)->send($p,$this->owner);
        $this->assertSame(1,$p->fresh()->attempts); $this->assertSame($this->owner->id,$p->fresh()->approved_by);
    }
    private function testChannel(): void {
        config(['market.test_enabled'=>true,'market.telegram_token'=>'fixture-not-a-real-token','market.test_chat_ids'=>['-10012345']]);
        $this->destination->update(['mode'=>'test','chat_id'=>'-10012345']);
    }
    private function api(array $send=['ok'=>true,'result'=>['message_id'=>42]],bool $canPost=true): void {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(function($r) use ($send,$canPost) {
            if (str_ends_with($r->url(),'/getMe')) return Http::response(['ok'=>true,'result'=>['id'=>123]]);
            if (str_ends_with($r->url(),'/getChat')) return Http::response(['ok'=>true,'result'=>['id'=>-10012345,'type'=>'channel']]);
            if (str_ends_with($r->url(),'/getChatMember')) return Http::response(['ok'=>true,'result'=>['status'=>'administrator','can_post_messages'=>$canPost]]);
            return Http::response($send);
        });
    }
    public function test_test_channel_preflight_and_exact_content(): void {
        $this->testChannel(); $this->api(); $p=$this->publication(); $svc=app(PublishingService::class);
        $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('42',$p->fresh()->message_id);
        Http::assertSent(fn($r)=>str_ends_with($r->url(),'/sendMessage') && $r['text']===$p->content && $r['chat_id']==='-10012345');
        Http::assertSentCount(4);
    }
    public function test_post_permission_failure_never_calls_send_and_explicit_retry_is_safe(): void {
        $this->testChannel(); $this->api(canPost:false); $p=$this->publication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('failed',$p->fresh()->status); $this->assertSame('posting_permission_required',$p->fresh()->error_code);
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/sendMessage'));
        $this->api(); $svc->send($p,$this->owner); $this->assertSame('sent',$p->fresh()->status); $this->assertSame(2,$p->fresh()->attempts);
    }
    public function test_timeout_unknown_delivery_is_never_retried(): void {
        $this->testChannel();
        Http::fake(function($r) {
            if (str_ends_with($r->url(),'/sendMessage')) throw new \Illuminate\Http\Client\ConnectionException('fixture timeout token must not be logged');
            if (str_ends_with($r->url(),'/getMe')) return Http::response(['ok'=>true,'result'=>['id'=>123]]);
            if (str_ends_with($r->url(),'/getChat')) return Http::response(['ok'=>true,'result'=>['id'=>-10012345,'type'=>'channel']]);
            return Http::response(['ok'=>true,'result'=>['status'=>'administrator','can_post_messages'=>true]]);
        });
        $p=$this->publication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('unknown',$p->fresh()->status); $svc->send($p,$this->owner); $this->assertSame(1,$p->fresh()->attempts);
        $this->actingAs($this->owner)->get('/dashboard/publications/'.$p->id)->assertOk()->assertDontSee('fixture timeout')->assertDontSee('fixture-not-a-real-token');
        $this->post('/dashboard/publications/'.$p->id.'/review',['message_id'=>'77','review_note'=>'Sample private-channel inspection confirms delivery.'])->assertRedirect();
        $this->assertSame('sent',$p->fresh()->status);
    }
    public function test_allowlist_test_switch_and_production_blocks(): void {
        $this->testChannel(); config(['market.test_chat_ids'=>[]]); $p=$this->publication(); $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('destination_blocked',$p->fresh()->error_code); Http::assertNothingSent();
        $prod=Destination::create(['name'=>'Forbidden production','mode'=>'production','scope'=>'public','chat_id'=>'production-fixture','enabled'=>true]);
        $this->actingAs($this->owner)->post('/dashboard/preview',['source_type'=>'recap','source_id'=>0,'date'=>'2026-12-04','destination_id'=>$prod->id])->assertUnprocessable();
    }
    public function test_cambodia_midnight_is_half_open_utc_range(): void {
        [$start,$end]=MarketClock::bounds('2026-12-04');
        $this->assertSame('2026-12-03 17:00:00',$start->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-04 17:00:00',$end->format('Y-m-d H:i:s'));
        foreach (['2026-12-03 16:59:59','2026-12-03 17:00:00','2026-12-04 16:59:59','2026-12-04 17:00:00'] as $at) $this->signal(['status'=>'manual','signal_at'=>$at]);
        $this->assertCount(2,app(RecapService::class)->report('2026-12-04')['signals']);
    }
    public function test_realized_pnl_signed_swap_and_currency_account_isolation(): void {
        $this->actingAs($this->editor);
        foreach ([['demo','USD','100','2','1','-3'],['demo','USD','-50','2','1','1'],['live','KHR','10000','20','10','-5'],['live','USD','20','0','0','2']] as $i=>[$type,$currency,$gross,$commission,$fees,$swap]) {
            $this->post('/dashboard/trades',['reference'=>'fixture-'.$i,'account_type'=>$type,'currency'=>$currency,'gross'=>$gross,'commission'=>$commission,'fees'=>$fees,'swap'=>$swap,'closed_at'=>'2026-12-04T23:59','notes'=>'Closed test trade; no cash flows.','sample'=>1])->assertSessionHasNoErrors();
        }
        $totals=app(RecapService::class)->report('2026-12-04')['totals'];
        $this->assertSame('42.0000',$totals['demo / USD / sample']); $this->assertSame('9965.0000',$totals['live / KHR / sample']); $this->assertSame('22.0000',$totals['live / USD / sample']);
        $this->post('/dashboard/trades',['reference'=>'missing','account_type'=>'demo','currency'=>'USD','gross'=>'5','closed_at'=>'2026-12-04T10:00','notes'=>'Missing costs are not zero','sample'=>1])->assertSessionHasErrors(['commission','fees','swap']);
        $this->assertStringNotContainsString('9965',app(RecapService::class)->text('2026-12-04'));
    }
    public function test_security_default_gates_and_bilingual_public_pages(): void {
        $this->get('/dashboard')->assertRedirect('/login'); $this->get('/register')->assertNotFound(); $this->post('/register',[])->assertNotFound();
        $this->get('/signals')->assertNotFound(); $this->get('/performance')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('lang="km"',false);
        $this->post('/locale',['locale'=>'en'])->assertRedirect(); $this->get('/')->assertSee('Gold Journal');
        $this->get('/profile')->assertOk(); $this->get('/category/education')->assertOk();
        $this->actingAs($this->editor)->post('/dashboard/settings',['key'=>'public_signals','enabled'=>1,'approval_note'=>'unauthorized'])->assertForbidden();
        $this->actingAs($this->owner)->post('/dashboard/settings',['key'=>'public_signals','enabled'=>1])->assertSessionHasErrors('approval_note');
    }
    public function test_scheduled_approved_recap_off_by_default_then_dispatches_once(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-04 10:00:00','UTC'));
        $p=app(PublishingService::class)->preview('recap',0,$this->destination,$this->editor,'2026-12-04'); app(PublishingService::class)->approve($p,$this->owner);
        $this->actingAs($this->owner)->post('/dashboard/publications/'.$p->id.'/schedule',['scheduled_at'=>'2026-12-04T17:01'])->assertUnprocessable();
        config(['market.scheduling_enabled'=>true]);
        $this->post('/dashboard/publications/'.$p->id.'/schedule',['scheduled_at'=>'2026-12-04T17:01'])->assertRedirect();
        $this->assertSame('2026-12-04 10:01:00',$p->fresh()->scheduled_at->format('Y-m-d H:i:s'));
        $this->post('/dashboard/publications/'.$p->id.'/cancel-schedule')->assertRedirect();
        $this->assertNull($p->fresh()->scheduled_at);
        $this->post('/dashboard/publications/'.$p->id.'/schedule',['scheduled_at'=>'2026-12-04T17:01'])->assertRedirect();
        $this->travel(2)->minutes(); $this->artisan('recaps:dispatch')->assertExitCode(0); $this->artisan('recaps:dispatch')->assertExitCode(0);
        $this->assertSame('sent',$p->fresh()->status); $this->assertSame(1,$p->fresh()->attempts);
    }
    public function test_dashboard_pages_render_and_content_is_escaped_and_sourced(): void {
        $this->seed(); $this->actingAs($this->owner);
        foreach (['/dashboard','/dashboard/signals','/dashboard/signals/create','/dashboard/content','/dashboard/trades','/dashboard/recap','/dashboard/settings'] as $url) $this->get($url)->assertOk();
        $this->post('/dashboard/articles',['category'=>'news','title_km'=>'ព័ត៌មានគំរូ','title_en'=>'Sample <script>alert(1)</script>','body_km'=>'អត្ថបទគំរូ','body_en'=>'Sample body','source_url'=>'https://example.com/source','sample'=>1,'published'=>1])->assertSessionHasNoErrors();
        $a=Article::latest('id')->first(); $this->withSession(['locale'=>'en'])->get('/articles/'.$a->id)->assertOk()->assertDontSee('<script>alert(1)</script>',false)->assertSee('https://example.com/source');
        $this->post('/dashboard/prices',['instrument'=>'XAU/USD','value'=>'2600','unit'=>'USD / oz','source'=>'Fixture only','source_url'=>'https://example.com/price','observed_at'=>'2026-12-04T00:00','kind'=>'previous_close','sample'=>1,'published'=>1])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-03 17:00:00',Price::latest('id')->first()->observed_at->format('Y-m-d H:i:s'));
    }
    public function test_frozen_signal_and_append_only_evidence_cannot_be_overwritten(): void {
        $s=$this->signal(); $this->publication($s);
        $this->expectException(\LogicException::class); $s->refresh()->update(['analysis'=>'Rewrite published history']);
    }
    public function test_publication_payload_is_immutable(): void {
        $p=$this->publication(); $this->expectException(\LogicException::class); $p->update(['content'=>'Changed after preview']);
    }
    public function test_append_only_outcome_cannot_be_updated(): void {
        $s=$this->signal(['status'=>'manual']);
        $o=Outcome::create(['signal_id'=>$s->id,'user_id'=>$this->editor->id,'triggered'=>'unknown','result'=>'unverified','evidence'=>'Sample uncertain evidence','occurred_at'=>'2026-12-04 10:00:00']);
        $this->expectException(\LogicException::class); $o->update(['result'=>'win']);
    }
}
