<?php

namespace App\Services;

use Illuminate\Support\HtmlString;

class TelegramText {
    public static function utf16Length(string $text): int {
        return intdiv(strlen(mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')), 2);
    }

    public static function boldEntity(string $text, string $heading): array {
        $start = strpos($text, $heading);
        if ($start === false) throw new \LogicException('Heading is missing from the outgoing text.');
        return ['type'=>'bold', 'offset'=>self::utf16Length(substr($text,0,$start)), 'length'=>self::utf16Length($heading)];
    }

    // Render only supported entities. All operator text is escaped, never interpreted as HTML.
    public static function preview(string $text, array $entities): HtmlString {
        $utf16 = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
        $cursor = 0; $html = '';
        usort($entities, fn($a,$b)=>($a['offset'] ?? 0)<=>($b['offset'] ?? 0));
        $slice = fn($start,$length)=>mb_convert_encoding(substr($utf16,$start*2,$length*2),'UTF-8','UTF-16LE');
        foreach ($entities as $entity) {
            $offset=$entity['offset'] ?? null; $length=$entity['length'] ?? null;
            if (($entity['type'] ?? '') !== 'bold' || !is_int($offset) || !is_int($length) || $offset<$cursor || $length<=0 || ($offset+$length)*2>strlen($utf16)) continue;
            $html .= e($slice($cursor,$offset-$cursor)).'<strong>'.e($slice($offset,$length)).'</strong>';
            $cursor = $offset+$length;
        }
        $html .= e($slice($cursor,intdiv(strlen($utf16),2)-$cursor));
        return new HtmlString($html);
    }
}
