<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Outcome extends Model {
use AppendOnly;
protected $guarded=['id'];
protected function casts(): array { return ['occurred_at'=>'immutable_datetime','chronology_confirmed'=>'boolean']; }
}
