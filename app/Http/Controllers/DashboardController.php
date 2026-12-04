<?php
namespace App\Http\Controllers;
use App\Models\{Signal,Outcome,Correction,ClosedTrade,Article,Price,Destination,Publication,Setting,AuditEvent};
use App\Services\{MarketClock,RecapService,PublishingService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class DashboardController extends Controller {
    private function owner(Request $r): void { abort_unless($r->user()->role === 'owner',403); }
    public function index() { return view('dashboard.index',['signals'=>Signal::with('latestOutcome')->latest()->limit(8)->get(),'publications'=>Publication::with('destination')->latest()->limit(8)->get()]); }
    public function signals() { return view('dashboard.signals',['signals'=>Signal::with('latestOutcome')->latest()->paginate(20)]); }
    public function createSignal() { return view('dashboard.signal-form'); }
    public function storeSignal(Request $r) {
        $d=$r->validate([
            'direction'=>'required|in:buy,sell','entry_low'=>'required|numeric|gt:0|decimal:0,4|max:99999999',
            'entry_high'=>'nullable|numeric|gte:entry_low|decimal:0,4|max:99999999','stop_loss'=>'required|numeric|gt:0|decimal:0,4|max:99999999',
            'targets'=>'required|string|max:250','analysis'=>'required|string|max:1800',
            'risk_percent'=>'nullable|required_with:reward_percent|numeric|decimal:0,2|between:0.01,100',
            'reward_percent'=>'nullable|required_with:risk_percent|numeric|decimal:0,2|between:0.01,100',
            'signal_at'=>'required|date_format:Y-m-d\TH:i','status'=>'required|in:draft,manual',
            'original_url'=>['nullable','required_if:status,manual','regex:~^https://t\.me/(?:c/\d+|[A-Za-z0-9_]+)/\d+$~','max:1000'],
            'sample'=>'required|boolean',
        ]);
        $targets=array_map('trim',explode(',',$d['targets']));
        if (count($targets)>5 || collect($targets)->contains(fn($v)=>!preg_match('/^\d{1,8}(\.\d{1,4})?$/',$v) || (float)$v<=0)) return back()->withErrors(['targets'=>__('ui.invalid_targets')])->withInput();
        $entryHigh=$d['entry_high'] ?? $d['entry_low'];
        $valid=$d['direction']==='buy' ? $d['stop_loss']<$d['entry_low'] && min($targets)>$entryHigh : $d['stop_loss']>$entryHigh && max($targets)<$d['entry_low'];
        if (!$valid) return back()->withErrors(['stop_loss'=>__('ui.invalid_levels')])->withInput();
        $s=Signal::create([...$d,'user_id'=>$r->user()->id,'targets'=>$targets,'signal_at'=>MarketClock::utc($d['signal_at'])]);
        $this->audit($r,'signal_created','signal:'.$s->id);
        return redirect('/dashboard/signals/'.$s->id)->with('notice',__('ui.saved'));
    }
    public function signal(Signal $signal) { return view('dashboard.signal',['signal'=>$signal->load(['outcomes','corrections']),'destinations'=>Destination::where('enabled',true)->get()]); }
    public function outcome(Request $r, Signal $signal) {
        abort_unless(in_array($signal->status,['manual','published']),422,'Record results only after publication or manual logging.');
        $d=$r->validate(['triggered'=>'required|in:yes,no,unknown','result'=>'required|in:open,win,loss,breakeven,cancelled,untriggered,unverified','evidence'=>'required|string|min:10|max:3000','chronology_confirmed'=>'nullable|boolean','occurred_at'=>'required|date_format:Y-m-d\TH:i']);
        if (in_array($d['result'],['win','loss','breakeven']) && ($d['triggered']!=='yes' || !$r->boolean('chronology_confirmed'))) return back()->withErrors(['result'=>__('ui.evidence_required')])->withInput();
        if (($d['result']==='untriggered' && $d['triggered']!=='no') || ($d['result']==='cancelled' && $d['triggered']==='yes') || ($d['triggered']==='unknown' && $d['result']!=='unverified')) return back()->withErrors(['result'=>__('ui.inconsistent_result')])->withInput();
        abort_if(MarketClock::utc($d['occurred_at'])->lt($signal->signal_at),422,'Outcome precedes the signal.');
        $signal->outcomes()->create([...$d,'user_id'=>$r->user()->id,'chronology_confirmed'=>$r->boolean('chronology_confirmed'),'occurred_at'=>MarketClock::utc($d['occurred_at'])]);
        $this->audit($r,'outcome_added','signal:'.$signal->id); return back()->with('notice',__('ui.saved'));
    }
    public function correction(Request $r, Signal $signal) {
        $d=$r->validate(['text'=>'required|string|min:10|max:2000']);
        $signal->corrections()->create($d+['user_id'=>$r->user()->id]); $this->audit($r,'correction_added','signal:'.$signal->id); return back()->with('notice',__('ui.saved'));
    }
    public function content() { return view('dashboard.content',['articles'=>Article::latest()->paginate(10),'prices'=>Price::latest()->limit(10)->get(),'destinations'=>Destination::where('enabled',true)->get()]); }
    public function article(Request $r) {
        $d=$r->validate(['category'=>'required|in:analysis,news,education','title_km'=>'required|string|max:200','title_en'=>'required|string|max:200','body_km'=>'required|string|max:1400','body_en'=>'required|string|max:1400','source_url'=>'nullable|url:https|max:1000','sample'=>'required|boolean','published'=>'nullable|boolean']);
        $d['published']=$r->boolean('published') && $r->user()->role==='owner';
        $a=Article::create($d); $this->audit($r,'article_created','article:'.$a->id); return back()->with('notice',__('ui.saved'));
    }
    public function publishArticle(Request $r, Article $article) { $this->owner($r); $article->update(['published'=>!$article->published]); $this->audit($r,'article_visibility','article:'.$article->id); return back(); }
    public function price(Request $r) {
        $d=$r->validate(['instrument'=>'required|string|max:80','value'=>'required|numeric|gt:0|decimal:0,4|max:99999999','unit'=>'required|string|max:80','source'=>'required|string|max:180','source_url'=>'required|url:https|max:1000','observed_at'=>'required|date_format:Y-m-d\TH:i','kind'=>'required|in:live,previous_close','sample'=>'required|boolean','published'=>'nullable|boolean']);
        $d['published']=$r->boolean('published') && $r->user()->role==='owner';
        $p=Price::create([...$d,'observed_at'=>MarketClock::utc($d['observed_at'])]); $this->audit($r,'price_created','price:'.$p->id); return back()->with('notice',__('ui.saved'));
    }
    public function publishPrice(Request $r, Price $price) { $this->owner($r); $price->update(['published'=>!$price->published]); $this->audit($r,'price_visibility','price:'.$price->id); return back(); }
    public function trades() { return view('dashboard.trades',['trades'=>ClosedTrade::latest('closed_at')->paginate(20)]); }
    public function trade(Request $r) {
        $d=$r->validate(['reference'=>['required','string','max:80',Rule::unique('closed_trades')->where('account_type',$r->input('account_type'))],'account_type'=>'required|in:demo,live','currency'=>'required|regex:/^[A-Z]{3}$/','gross'=>'required|numeric|decimal:0,4|between:-999999999,999999999','commission'=>'required|numeric|decimal:0,4|between:0,999999999','fees'=>'required|numeric|decimal:0,4|between:0,999999999','swap'=>'required|numeric|decimal:0,4|between:-999999999,999999999','closed_at'=>'required|date_format:Y-m-d\TH:i','notes'=>'required|string|max:2000','sample'=>'required|boolean']);
        ClosedTrade::create([...$d,'closed_at'=>MarketClock::utc($d['closed_at']),'user_id'=>$r->user()->id]); $this->audit($r,'closed_trade_added','trade'); return back()->with('notice',__('ui.saved'));
    }
    public function recap(Request $r, RecapService $recap) {
        $d=$r->validate(['date'=>'nullable|date_format:Y-m-d']); $date=$d['date'] ?? now('Asia/Phnom_Penh')->toDateString();
        return view('dashboard.recap',['report'=>$recap->report($date),'text'=>$recap->text($date),'destinations'=>Destination::where('enabled',true)->get()]);
    }
    public function preview(Request $r, PublishingService $svc) {
        $d=$r->validate(['source_type'=>'required|in:signal,article,price,recap,correction','source_id'=>'required|integer|min:0','destination_id'=>'required|integer|exists:destinations,id','date'=>'required_if:source_type,recap|nullable|date_format:Y-m-d']);
        $p=$svc->preview($d['source_type'],$d['source_id'],Destination::findOrFail($d['destination_id']),$r->user(),$d['date'] ?? null);
        return redirect('/dashboard/publications/'.$p->id);
    }
    public function publication(Publication $publication) { return view('dashboard.publication',['publication'=>$publication->load('destination')]); }
    public function approve(Request $r, Publication $publication, PublishingService $svc) { $svc->approve($publication,$r->user()); return back()->with('notice',__('ui.approved')); }
    public function send(Request $r, Publication $publication, PublishingService $svc) { $svc->send($publication,$r->user()); return back()->with('notice',__('ui.send_checked')); }
    public function schedule(Request $r, Publication $publication) {
        $this->owner($r); abort_unless(config('market.scheduling_enabled'),422,'Scheduling is disabled in server configuration.');
        $d=$r->validate(['scheduled_at'=>'required|date_format:Y-m-d\TH:i']); $at=MarketClock::utc($d['scheduled_at']); abort_unless($at->isFuture(),422);
        DB::transaction(function () use ($publication,$at) { $p=Publication::lockForUpdate()->findOrFail($publication->id); abort_unless($p->status==='approved' && $p->source_type==='recap',422); $p->update(['scheduled_at'=>$at]); });
        $this->audit($r,'recap_scheduled','publication:'.$publication->id); return back()->with('notice',__('ui.saved'));
    }
    public function cancelSchedule(Request $r, Publication $publication) {
        $this->owner($r);
        DB::transaction(function () use ($publication) { $p=Publication::lockForUpdate()->findOrFail($publication->id); abort_unless($p->status==='approved',422); $p->update(['scheduled_at'=>null]); });
        $this->audit($r,'schedule_cancelled','publication:'.$publication->id); return back()->with('notice',__('ui.saved'));
    }
    public function review(Request $r, Publication $publication) {
        $this->owner($r); $d=$r->validate(['message_id'=>'required|string|max:100','review_note'=>'required|string|min:10|max:1000']);
        DB::transaction(function () use ($publication,$r,$d) {
            $p=Publication::lockForUpdate()->findOrFail($publication->id); abort_unless($p->status==='unknown' || ($p->status==='sending' && $p->updated_at->lt(now()->subMinute())),422);
            $p->update($d+['status'=>'sent','sent_at'=>now()]);
            if ($p->source_type==='signal') Signal::findOrFail($p->source_id)->update(['status'=>'published']);
            $this->audit($r,'delivery_verified','publication:'.$p->id);
        }); return back()->with('notice',__('ui.saved'));
    }
    public function settings() { return view('dashboard.settings',['settings'=>Setting::all(),'destinations'=>Destination::all(),'productionDestination'=>Destination::where('mode','production')->where('scope','public')->where('chat_id',config('market.production_chat_id'))->first(),'events'=>AuditEvent::latest()->paginate(20)]); }
    public function production(Request $r) {
        $this->owner($r);
        $d=$r->validate(['enabled'=>'required|boolean','approval_note'=>'required_if:enabled,1|nullable|string|max:1000']);
        $enabled=$r->boolean('enabled');
        abort_if($enabled && config('market.production_enabled') !== true,422,'Enable the server production flag before owner activation.');
        DB::transaction(function () use ($r,$d,$enabled) {
            $destination=Destination::where('mode','production')->where('scope','public')->where('chat_id',config('market.production_chat_id'))->lockForUpdate()->firstOrFail();
            abort_unless(preg_match('/^-100\d+$/',$destination->chat_id),422,'Invalid production channel ID.');
            $destination->update(['enabled'=>$enabled]);
            $this->audit($r,$enabled?'production_enabled':'production_disabled','destination:'.$destination->id,'Channel '.$destination->chat_id.'. '.($d['approval_note'] ?? 'Owner disabled production.'));
        });
        return back()->with('notice',__('ui.saved'));
    }
    public function setting(Request $r) {
        $this->owner($r); $d=$r->validate(['key'=>'required|in:public_signals,public_performance,referrals','enabled'=>'required|boolean','approval_note'=>'required_if:enabled,1|nullable|string|max:1000']);
        Setting::updateOrCreate(['key'=>$d['key']],$d); $this->audit($r,'setting_changed',$d['key'],$d['approval_note'] ?? null); return back()->with('notice',__('ui.saved'));
    }
    private function audit(Request $r,string $action,string $subject,?string $detail=null): void { AuditEvent::create(['user_id'=>$r->user()->id,'action'=>$action,'subject'=>$subject,'detail'=>$detail]); }
}
