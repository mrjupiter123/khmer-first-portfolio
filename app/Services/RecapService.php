<?php
namespace App\Services;
use App\Models\{Signal,ClosedTrade};
class RecapService {
    public function report(string $date): array {
        [$start,$end] = MarketClock::bounds($date);
        $signals = Signal::with('outcomes')->whereIn('status',['published','manual'])->where('signal_at','>=',$start)->where('signal_at','<',$end)->get();
        $counts = array_fill_keys(['open','win','loss','breakeven','cancelled','untriggered','unverified'],0);
        foreach ($signals as $s) { $counts[$s->outcomes->last()?->result ?? 'open']++; }
        $trades = ClosedTrade::where('closed_at','>=',$start)->where('closed_at','<',$end)->get();
        $totals = [];
        foreach ($trades as $t) {
            $key = $t->account_type.' / '.$t->currency.' / '.($t->sample ? 'sample' : 'actual');
            $net = bcadd(bcsub(bcsub($t->gross,$t->commission,4),$t->fees,4),$t->swap,4);
            $totals[$key] = bcadd($totals[$key] ?? '0.0000',$net,4);
        }
        return compact('date','signals','counts','trades','totals');
    }
    public function text(string $date): string {
        $r = $this->report($date);
        $lines = ["សង្ខេបប្រចាំថ្ងៃ / Daily recap · {$date} ICT", 'Signal-date cohort; latest recorded outcomes.'];
        if ($r['signals']->isEmpty()) $lines[] = 'គ្មានសញ្ញាត្រូវបានកត់ត្រា / No signals recorded (no-trade day).';
        foreach ($r['counts'] as $key=>$count) $lines[] = ucfirst($key).': '.$count;
        $lines[] = 'Signal outcomes are not realized account profit. Unverified outcomes remain unverified.';
        $lines[] = 'Includes sample records when labelled. No account P&L or client records included.';
        $lines[] = PublishingService::RISK;
        return implode("\n",$lines);
    }
}
