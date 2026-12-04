<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Publication extends Model {
    protected $guarded = ['id'];
    protected function casts(): array { return ['approved_at'=>'immutable_datetime','sent_at'=>'immutable_datetime','scheduled_at'=>'immutable_datetime','entities'=>'array']; }
    public function destination() { return $this->belongsTo(Destination::class); }
    protected static function booted(): void {
        static::updating(function ($p) { if ($p->isDirty(['content','entities','destination_id','digest','source_type','source_id','created_by'])) throw new \LogicException('Immutable preview.'); });
        static::deleting(fn() => throw new \LogicException('Publications are retained.'));
    }
}
