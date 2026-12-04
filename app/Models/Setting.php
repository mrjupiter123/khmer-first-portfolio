<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    protected $guarded = ['id'];
    public static function enabled(string $key): bool { return (bool) static::where('key',$key)->value('enabled'); }
}
