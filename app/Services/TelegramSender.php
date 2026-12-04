<?php
namespace App\Services;
use App\Models\Destination;
use Illuminate\Support\Facades\Http;
class TelegramSender {
    // No exception message, URL, token, request body or Telegram response is logged.
    private function request(string $method, array $data): array {
        try {
            $response = Http::connectTimeout(5)->timeout(12)->post('https://api.telegram.org/bot'.config('market.telegram_token').'/'.$method,$data);
            $body = $response->json();
            if ($response->successful() && ($body['ok'] ?? false)) return ['ok'=>true,'result'=>$body['result']];
            return ['ok'=>false,'unknown'=>$response->serverError() || ($response->successful() && !isset($body['ok'])),'code'=>$response->status() === 429 ? 'rate_limited' : 'api_rejected'];
        } catch (\Throwable) { return ['ok'=>false,'unknown'=>true,'code'=>'delivery_unknown']; }
    }
    public function send(Destination $d, string $text, array $entities = []): array {
        if ($d->mode === 'mock') return ['status'=>'sent','message_id'=>'mock-'.bin2hex(random_bytes(8))];
        if ($d->mode === 'production') {
            if (!$d->productionAllowed() || !config('market.telegram_token')) return ['status'=>'failed','error_code'=>'destination_blocked'];
        } elseif ($d->mode !== 'test' || !config('market.test_enabled') || !config('market.telegram_token') || !in_array($d->chat_id,config('market.test_chat_ids'),true)) {
            return ['status'=>'failed','error_code'=>'destination_blocked'];
        }
        $me = $this->request('getMe',[]);
        if (!$me['ok']) return ['status'=>'failed','error_code'=>'preflight_failed'];
        $chat = $this->request('getChat',['chat_id'=>$d->chat_id]);
        if (!$chat['ok'] || ($chat['result']['type'] ?? '') !== 'channel' || ($d->mode === 'test' && !empty($chat['result']['username'])) || (string)($chat['result']['id'] ?? '') !== $d->chat_id) return ['status'=>'failed','error_code'=>$d->mode === 'test' ? 'private_channel_required' : 'channel_required'];
        $member = $this->request('getChatMember',['chat_id'=>$d->chat_id,'user_id'=>$me['result']['id']]);
        if (!$member['ok'] || ($member['result']['status'] ?? '') !== 'administrator' || !($member['result']['can_post_messages'] ?? false)) return ['status'=>'failed','error_code'=>'posting_permission_required'];
        $payload=['chat_id'=>$d->chat_id,'text'=>$text,'link_preview_options'=>['is_disabled'=>true]];
        if ($entities) $payload['entities']=$entities;
        $sent = $this->request('sendMessage',$payload);
        if (!$sent['ok']) return ['status'=>($sent['unknown'] ?? false) ? 'unknown' : 'failed','error_code'=>$sent['code']];
        if (!isset($sent['result']['message_id'])) return ['status'=>'unknown','error_code'=>'missing_message_id'];
        return ['status'=>'sent','message_id'=>(string)$sent['result']['message_id']];
    }
}
