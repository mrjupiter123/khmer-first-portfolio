<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Correction extends Model {
use AppendOnly;
protected $guarded=['id'];
protected function casts(): array { return []; }
}
