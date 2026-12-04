<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Price extends Model {
protected $guarded=['id'];
protected function casts(): array { return ['observed_at'=>'immutable_datetime','sample'=>'boolean','published'=>'boolean']; }
}
