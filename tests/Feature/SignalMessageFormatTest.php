<?php

namespace Tests\Feature;

use App\Models\{Destination,Publication,Signal,User};
use App\Services\{PublishingService,SignalMessage,TelegramText};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SignalMessageFormatTest extends TestCase {
    use RefreshDatabase;

    private User $owner;
    private Destination $destination;

    protected function setUp(): void {
        parent::setUp();
        Http::preventStrayRequests();
        $this->owner=User::factory()->create(['role'=>'owner']);
        $this->destination=Destination::create(['name'=>'Mock private','chat_id'=>'mock-format','mode'=>'mock','scope'=>'admin','enabled'=>true]);
        if (getenv('EXPECTED_DB_DRIVER')) $this->assertSame('mysql',\Illuminate\Support\Facades\DB::connection()->getDriverName());
    }

    private function signal(array $overrides=[]): Signal {
        return Signal::create($overrides+[
            'user_id'=>$this->owner->id,'direction'=>'sell','entry_low'=>'3600','stop_loss'=>'3614',
            'targets'=>['3587','3570'],'analysis'=>'ចំណុចចូលល្អ','signal_at'=>'2026-12-04 02:00:00',
            'status'=>'draft','sample'=>false,'risk_percent'=>'1','reward_percent'=>'5',
        ])->refresh();
    }

    public function test_sell_layout_matches_requested_lines_with_a_real_bold_entity(): void {
        $s=$this->signal();
        $message=app(SignalMessage::class)->format($s);
        $expected="🔴 SELL SIGNAL – លក់មាសចុះ\n\n💰 Entry: 3600\n🛑 Stop Loss: 3614\n🎯 TP1: 3587\n🎯 TP2: 3570\n\n🔥 ចំណុចចូលល្អ\n💰 Risk 1% → Reward 5%\n📊 គ្រប់គ្រងការជួញដូរបែបវិជ្ជាជីវៈ";
        $this->assertStringStartsWith($expected,$message['content']);
        $this->assertStringContainsString('04 Dec 2026 09:00 ICT',$message['content']);
        $this->assertStringContainsString(PublishingService::RISK,$message['content']);
        $this->assertSame(8,$message['entities'][0]['offset']); // Emoji takes two UTF-16 code units.
        $utf16=mb_convert_encoding($message['content'],'UTF-16LE','UTF-8'); $entity=$message['entities'][0];
        $selected=mb_convert_encoding(substr($utf16,$entity['offset']*2,$entity['length']*2),'UTF-8','UTF-16LE');
        $this->assertSame('SIGNAL – លក់មាសចុះ',$selected);
        $this->assertStringNotContainsString('**',$message['content']);
    }

    public function test_buy_range_multiple_targets_and_missing_percentages(): void {
        $message=app(SignalMessage::class)->format($this->signal([
            'direction'=>'buy','entry_low'=>'3600.2500','entry_high'=>'3601.5000','stop_loss'=>'3590',
            'targets'=>['3610.1000','3620','3630.0100'],'risk_percent'=>null,'reward_percent'=>null,'sample'=>true,
        ]));
        $this->assertStringStartsWith('🟢 BUY SIGNAL – ទិញមាសឡើង',$message['content']);
        $this->assertStringContainsString('SAMPLE / គំរូ',$message['content']);
        $this->assertStringContainsString('💰 Entry: 3600.25 – 3601.5',$message['content']);
        $this->assertStringContainsString('🎯 TP3: 3630.01',$message['content']);
        $this->assertStringNotContainsString('💰 Risk ',$message['content']);
    }

    public function test_percentages_are_optional_paired_and_never_defaulted(): void {
        $data=['direction'=>'sell','entry_low'=>'3600','stop_loss'=>'3614','targets'=>'3587,3570',
            'analysis'=>'ចំណុចចូលល្អ','signal_at'=>'2026-12-04T09:00','status'=>'draft','sample'=>1];
        $this->actingAs($this->owner)->post('/dashboard/signals',$data+['risk_percent'=>1])->assertSessionHasErrors('reward_percent');
        $this->post('/dashboard/signals',$data+['reward_percent'=>5])->assertSessionHasErrors('risk_percent');
        $this->post('/dashboard/signals',$data+['risk_percent'=>0,'reward_percent'=>101])->assertSessionHasErrors(['risk_percent','reward_percent']);
        $this->post('/dashboard/signals',$data)->assertSessionHasNoErrors();
        $s=Signal::latest('id')->first();
        $this->assertNull($s->risk_percent); $this->assertNull($s->reward_percent);
        $this->post('/dashboard/signals',$data+['risk_percent'=>1,'reward_percent'=>5])->assertSessionHasNoErrors();
        $s=Signal::latest('id')->first();
        $this->assertSame('1.00',$s->risk_percent); $this->assertSame('5.00',$s->reward_percent);
        $this->get('/dashboard/signals/create')->assertOk();
    }

    public function test_preview_renders_only_the_heading_bold_and_escapes_analysis(): void {
        $s=$this->signal(['analysis'=>'🔥 ចំណុចចូលល្អ <script>alert(1)</script> & **plain**']);
        $p=app(PublishingService::class)->preview('signal',$s->id,$this->destination,$this->owner);
        $this->actingAs($this->owner)->get('/dashboard/publications/'.$p->id)->assertOk()
            ->assertSee('<strong>SIGNAL – លក់មាសចុះ</strong>',false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;',false)->assertDontSee('<script>alert(1)</script>',false);
        $this->assertSame(1,substr_count($p->content,'🔥'));
        $again=app(PublishingService::class)->preview('signal',$s->id,$this->destination,$this->owner);
        $this->assertSame($p->id,$again->id);
    }

    public function test_mocked_telegram_receives_exact_approved_text_and_entities_once(): void {
        config(['market.test_enabled'=>true,'market.test_chat_ids'=>['-10012345'],'market.telegram_token'=>'fixture-format-token']);
        $this->destination->update(['mode'=>'test','chat_id'=>'-10012345']);
        Http::fake(function($r) {
            if (str_ends_with($r->url(),'/getMe')) return Http::response(['ok'=>true,'result'=>['id'=>123]]);
            if (str_ends_with($r->url(),'/getChat')) return Http::response(['ok'=>true,'result'=>['id'=>-10012345,'type'=>'channel']]);
            if (str_ends_with($r->url(),'/getChatMember')) return Http::response(['ok'=>true,'result'=>['status'=>'administrator','can_post_messages'=>true]]);
            return Http::response(['ok'=>true,'result'=>['message_id'=>55]]);
        });
        $svc=app(PublishingService::class); $p=$svc->preview('signal',$this->signal()->id,$this->destination,$this->owner);
        $svc->approve($p,$this->owner); $svc->send($p,$this->owner); $svc->send($p,$this->owner);
        Http::assertSent(fn($r)=>str_ends_with($r->url(),'/sendMessage') && $r['text']===$p->content && $r['entities']===$p->entities && !isset($r['parse_mode']));
        Http::assertSentCount(4);
        $this->assertSame(1,$p->fresh()->attempts);
    }

    public function test_formatting_entities_cannot_change_after_preview(): void {
        $p=app(PublishingService::class)->preview('signal',$this->signal()->id,$this->destination,$this->owner);
        $this->expectException(\LogicException::class); $p->update(['entities'=>[]]);
    }

    public function test_planned_percentages_cannot_change_on_a_frozen_signal(): void {
        $s=$this->signal(); app(PublishingService::class)->preview('signal',$s->id,$this->destination,$this->owner);
        $this->expectException(\LogicException::class); $s->refresh()->update(['reward_percent'=>10]);
    }

    public function test_existing_plain_text_publication_is_sent_without_reformatting(): void {
        $s=$this->signal(['status'=>'frozen']);
        $p=Publication::create(['source_type'=>'signal','source_id'=>$s->id,'destination_id'=>$this->destination->id,
            'content'=>'Original plain-text snapshot','digest'=>hash('sha256','legacy-fixture'),'created_by'=>$this->owner->id]);
        $svc=app(PublishingService::class); $svc->approve($p,$this->owner); $svc->send($p,$this->owner);
        $this->assertSame('Original plain-text snapshot',$p->fresh()->content);
        $this->assertNull($p->fresh()->entities);
        $this->assertSame('Original &lt;text&gt;', (string)TelegramText::preview('Original <text>',[]));
    }
}
