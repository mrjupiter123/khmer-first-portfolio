<?php
namespace App\Services;
use App\Models\{Signal,Article,Price,Correction,Publication,Destination,Setting,AuditEvent,User};
use Illuminate\Support\Facades\DB;
class PublishingService {
    public const RISK = 'ហានិភ័យ / Risk: Gold and forex trading can cause losses. Educational content only; no guaranteed returns. Commission disclosure: broker affiliation is a placeholder; referral links are disabled unless approved and disclosed.';
    public function preview(string $type, int $id, Destination $d, User $actor, ?string $date = null): Publication {
        $this->gate($type,$d);
        return DB::transaction(function () use ($type,$id,$d,$actor,$date) {
            $text = match ($type) {
                'signal' => $this->signalText(Signal::lockForUpdate()->findOrFail($id)),
                'article' => $this->articleText(Article::findOrFail($id)),
                'price' => $this->priceText(Price::findOrFail($id)),
                'correction' => $this->correctionText(Correction::findOrFail($id)),
                'recap' => app(RecapService::class)->text($date),
                default => abort(422),
            };
            abort_if(mb_strlen($text)>4000,422,'Telegram text exceeds 4,000 characters. Shorten the draft.');
            $digest = hash('sha256',implode('|',[$type,$id,$d->id,$text]));
            return Publication::firstOrCreate(['digest'=>$digest],['source_type'=>$type,'source_id'=>$id,'destination_id'=>$d->id,'content'=>$text,'created_by'=>$actor->id]);
        });
    }
    public function gate(string $type, Destination $d): void {
        if ($d->mode === 'production') {
            abort_unless($d->productionAllowed(),422,'Production publishing is disabled or destination is not configured.');
            abort_unless(in_array($type,['signal','correction','recap','article','price']),422);
            if (in_array($type,['signal','correction'])) abort_unless(Setting::enabled('public_signals'),403,'Public signals compliance gate is off.');
            if ($type === 'recap') abort_unless(Setting::enabled('public_performance'),403,'Public performance compliance gate is off.');
            return;
        }
        abort_unless($d->enabled && in_array($d->mode,['mock','test']),422,'Production publishing is disabled.');
        if ($d->scope === 'public') abort_unless(Setting::enabled(in_array($type,['signal','correction']) ? 'public_signals' : 'public_performance') && in_array($type,['signal','correction','recap']),403,'Compliance gate is off.');
    }
    private function signalText(Signal $s): string {
        abort_unless(in_array($s->status,['draft','frozen']),422,'Manually logged or published signals cannot be reposted.');
        if ($s->status === 'draft') $s->update(['status'=>'frozen']);
        return ($s->sample ? "SAMPLE / គំរូ\n" : '')."XAU/USD · ".strtoupper($s->direction)."\nEntry: {$s->entry_low}".($s->entry_high ? " – {$s->entry_high}" : '')."\nSL: {$s->stop_loss}\nTargets: ".implode(', ',$s->targets)."\n".MarketClock::display($s->signal_at)."\n{$s->analysis}\n".self::RISK;
    }
    private function articleText(Article $a): string { return ($a->sample ? "SAMPLE / គំរូ\n" : '').$a->title_km."\n".$a->body_km."\n".$a->title_en."\n".$a->body_en."\nSource: ".$a->source_url."\n".self::RISK; }
    private function priceText(Price $p): string { return ($p->sample ? "SAMPLE / គំរូ\n" : '')."{$p->instrument}: {$p->value} {$p->unit}\n{$p->kind}\nSource: {$p->source} {$p->source_url}\n".MarketClock::display($p->observed_at)."\n".self::RISK; }
    private function correctionText(Correction $c): string { return "Correction / កំណែតម្រូវ · Signal #{$c->signal_id}\n{$c->text}\nOriginal retained.\n".self::RISK; }
    public function approve(Publication $p, User $actor): void {
        abort_unless($actor->role === 'owner',403);
        DB::transaction(function () use ($p,$actor) {
            $p = Publication::lockForUpdate()->findOrFail($p->id); $this->gate($p->source_type,$p->destination);
            if ($p->status !== 'preview') return;
            $p->update(['status'=>'approved','approved_by'=>$actor->id,'approved_at'=>now()]);
            $this->audit($actor,'approve',$p);
        });
    }
    public function send(Publication $p, User $actor): Publication {
        abort_unless($actor->role === 'owner',403);
        $claimed = DB::transaction(function () use ($p,$actor) {
            $p = Publication::lockForUpdate()->findOrFail($p->id); $this->gate($p->source_type,$p->destination);
            if (!in_array($p->status,['approved','failed'])) return null;
            abort_unless($p->approved_by,422);
            $p->update(['status'=>'sending','sent_by'=>$actor->id,'attempts'=>$p->attempts+1,'error_code'=>null,'scheduled_at'=>null]);
            $this->audit($actor,'send_attempt',$p); return $p;
        });
        if (!$claimed) return $p->refresh();
        try { $result = app(TelegramSender::class)->send($claimed->destination,$claimed->content); }
        catch (\Throwable) { $result = ['status'=>'unknown','error_code'=>'delivery_unknown']; }
        DB::transaction(function () use ($claimed,$result,$actor) {
            $claimed->update($result + ['sent_at'=>$result['status'] === 'sent' ? now() : null]);
            if ($result['status'] === 'sent' && $claimed->source_type === 'signal') Signal::findOrFail($claimed->source_id)->update(['status'=>'published']);
            $this->audit($actor,$result['status'],$claimed);
        });
        return $claimed->refresh();
    }
    public function audit(User $actor,string $action,Publication $p): void { AuditEvent::create(['user_id'=>$actor->id,'action'=>$action,'subject'=>'publication:'.$p->id]); }
}
