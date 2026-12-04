<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Signal extends Model {
    protected $guarded = ['id'];
    protected function casts(): array { return ['targets'=>'array','signal_at'=>'immutable_datetime','sample'=>'boolean','risk_percent'=>'decimal:2','reward_percent'=>'decimal:2']; }
    public function outcomes() { return $this->hasMany(Outcome::class)->orderBy('id'); }
    public function corrections() { return $this->hasMany(Correction::class)->orderBy('id'); }
    public function latestOutcome() { return $this->hasOne(Outcome::class)->latestOfMany(); }
    protected static function booted(): void {
        static::updating(function ($s) {
            if ($s->getOriginal('status') !== 'draft' && $s->isDirty(['direction','entry_low','entry_high','stop_loss','targets','analysis','signal_at','original_url','sample','risk_percent','reward_percent'])) throw new \LogicException('Frozen signal. Add a correction.');
        });
        static::deleting(fn() => throw new \LogicException('Signals are retained.'));
    }
}
