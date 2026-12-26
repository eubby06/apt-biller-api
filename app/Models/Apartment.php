<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'location',
    'user_id',
    'status'
])]
class Apartment extends Model
{
    public function apartment(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
