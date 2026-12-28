<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanQuantityHistory extends Model
{
    protected $fillable = [
        'entry_type',
        'entry_id',
        'old_quantity',
        'new_quantity',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
