<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tenant_id',
    'water_rate',
    'electricity_rate',
    'internet_lowspeed_rate',
    'internet_highspeed_rate',
    'parking_rate',
])]
class Setting extends Model
{
    //
}
