<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    protected $table = 't_transactions';

    protected $fillable = [
        'uuid',
        'user_id',
        'recipient_id',
        'user_voucher_id',
        'midtrans_order_id',
        'payment_url',
        'amount_idr',
        'amount_foreign',
        'exchange_rate',
        'currency_code',
        'discount_applied',
        'admin_fee',        // ← tambah ini
        'status',
        'points_earned',
        'midtrans_logs',
        'transfer_logs',
        'expired_date',
    ];

    protected $casts = [
        'expired_date'  => 'datetime',
        'midtrans_logs' => 'array',
        'transfer_logs' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            $model->uuid = Str::uuid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    public function userVoucher(): BelongsTo
    {
        return $this->belongsTo(UserVoucher::class);
    }
}