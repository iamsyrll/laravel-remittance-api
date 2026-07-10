<?php

namespace App\Repositories;

use App\Models\Voucher;
use App\Models\UserVoucher;
use Illuminate\Database\Eloquent\Collection;

class VoucherRepository
{
    public function findByCode(string $code): ?Voucher
    {
        return Voucher::where('code', $code)
            ->where('is_active', true)
            ->first();
    }

    public function findActiveByIdAndUserId(int $id, int $userId): ?UserVoucher
    {
        return UserVoucher::where('id', $id)
            ->where('user_id', $userId)
            ->where('is_used', false)
            ->with('voucher')
            ->lockForUpdate()
            ->first();
    }

    public function findUserVouchers(int $userId): Collection
    {
        return UserVoucher::where('user_id', $userId)
            ->with('voucher')
            ->get();
    }

    public function createUserVoucher(int $userId, int $voucherId): UserVoucher
    {
        return UserVoucher::create([
            'user_id'     => $userId,
            'voucher_id'  => $voucherId,
            'is_used'     => false,
            'redeemed_at' => now(),
        ]);
    }

    public function markAsUsed(int $id): void
    {
        UserVoucher::where('id', $id)
            ->update([
                'is_used'     => true,
                'redeemed_at' => now(),
            ]);
    }
}