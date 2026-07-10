<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserVoucher extends Model
{
    protected $table = 't_user_vouchers';
    protected $fillable = [
        'user_id',
        'voucher_id',
        'is_used',
        'redeemed_at',
    ];

    protected $casts = [
        'is_used'     => 'boolean',
        'redeemed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}