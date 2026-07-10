<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'm_vouchers';
    protected $fillable = [
        'code',
        'discount_amount',
        'points_required',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}