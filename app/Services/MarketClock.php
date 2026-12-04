<?php
namespace App\Services;
use Carbon\CarbonImmutable;
class MarketClock {
    public static function utc(string $local): CarbonImmutable { return CarbonImmutable::parse($local, 'Asia/Phnom_Penh')->utc(); }
    public static function bounds(string $date): array {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Phnom_Penh');
        return [$start->utc(), $start->addDay()->utc()];
    }
    public static function display($date): string { return CarbonImmutable::parse($date, 'UTC')->setTimezone('Asia/Phnom_Penh')->format('d M Y H:i').' ICT'; }
}
