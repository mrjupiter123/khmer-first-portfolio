<?php

namespace App\Services;

use App\Models\Signal;

class SignalMessage {
    public static function number(string|int|float $number): string {
        $number=(string)$number;
        return str_contains($number,'.') ? rtrim(rtrim($number,'0'),'.') : $number;
    }

    public function format(Signal $signal): array {
        $sell=$signal->direction==='sell';
        $heading=$sell ? 'SIGNAL – លក់មាសចុះ' : 'SIGNAL – ទិញមាសឡើង';
        $lines=[($sell ? '🔴 SELL ' : '🟢 BUY ').$heading, ''];
        if ($signal->sample) { $lines[]='SAMPLE / គំរូ'; $lines[]=''; }
        $entry=self::number($signal->entry_low);
        if ($signal->entry_high !== null) $entry.=' – '.self::number($signal->entry_high);
        $lines[]='💰 Entry: '.$entry;
        $lines[]='🛑 Stop Loss: '.self::number($signal->stop_loss);
        foreach (array_values($signal->targets) as $index=>$target) $lines[]='🎯 TP'.($index+1).': '.self::number($target);
        $lines[]='';
        $analysis=trim($signal->analysis);
        $lines[]=str_starts_with($analysis,'🔥') ? $analysis : '🔥 '.$analysis;
        // These are explicitly entered plans, never inferred from prices, account data or results.
        if ($signal->risk_percent !== null && $signal->reward_percent !== null) {
            $lines[]='💰 Risk '.self::number($signal->risk_percent).'% → Reward '.self::number($signal->reward_percent).'%';
        }
        $lines[]='📊 គ្រប់គ្រងការជួញដូរបែបវិជ្ជាជីវៈ';
        $lines[]='';
        $lines[]='🕒 XAU/USD · '.MarketClock::display($signal->signal_at);
        $lines[]=PublishingService::RISK;
        $text=implode("\n",$lines);
        return ['content'=>$text,'entities'=>[TelegramText::boldEntity($text,$heading)]];
    }
}
