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
public function productionAllowed(): bool {
    return $this->mode === 'production'
        && $this->scope === 'public'
        && $this->enabled
        && config('market.production_enabled') === true
        && preg_match('/^-100\d+$/', (string) config('market.production_chat_id'))
        && $this->chat_id === (string) config('market.production_chat_id');
}
}
