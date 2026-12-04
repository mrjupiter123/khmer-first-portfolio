<?php
namespace App\Models;
trait AppendOnly {
    protected static function bootAppendOnly(): void {
        static::updating(fn() => throw new \LogicException('Append-only record: add a correction.'));
        static::deleting(fn() => throw new \LogicException('Append-only record: add a correction.'));
    }
}
