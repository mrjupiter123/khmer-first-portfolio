<?php
namespace App\Logging;
use Monolog\LogRecord;
class RedactSecrets {
    public function __invoke($logger): void { $logger->pushProcessor(fn(LogRecord $record) => $this->process($record)); }
    public function process(LogRecord $record): LogRecord {
        $secrets=array_filter([config('market.telegram_token'),config('database.connections.mysql.password')],fn($v)=>is_string($v) && strlen($v)>3);
        $clean=function($value) use (&$clean,$secrets) {
            if (is_array($value)) {
                $result=[];
                foreach ($value as $key=>$item) $result[$key]=preg_match('/password|token|authorization|secret/i',(string)$key) ? '[REDACTED]' : $clean($item);
                return $result;
            }
            if ($value instanceof \Throwable) return '[exception redacted]';
            if (!is_string($value)) return is_object($value) ? '[object redacted]' : $value;
            $value=str_replace($secrets,'[REDACTED]',$value);
            return preg_replace('~bot\d+:[A-Za-z0-9_-]+~','bot[REDACTED]',$value);
        };
        return $record->with(message:$clean($record->message),context:$clean($record->context),extra:$clean($record->extra));
    }
}
