<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Destination extends Model {
protected $guarded=['id'];
protected static function booted(): void {
    static::updating(function ($d) {
        if ($d->isDirty(['name','mode','scope','chat_id']) && Publication::where('destination_id',$d->id)->exists()) throw new \LogicException('Destination used by immutable previews. Create a new destination.');
    });
}
protected function casts(): array { return ['enabled'=>'boolean']; }
}
