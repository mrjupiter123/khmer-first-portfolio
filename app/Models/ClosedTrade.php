<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClosedTrade extends Model {
use AppendOnly;
protected $guarded=['id'];
protected function casts(): array { return ['closed_at'=>'immutable_datetime','sample'=>'boolean','gross'=>'decimal:4','commission'=>'decimal:4','fees'=>'decimal:4','swap'=>'decimal:4']; }
}
