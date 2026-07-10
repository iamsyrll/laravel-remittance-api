<?php

namespace App\Services;

use App\Models\UserVoucher;
use App\Repositories\UserRepository;
use App\Repositories\VoucherRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class VoucherService
{
    public function __construct(
        private readonly VoucherRepository $voucherRepository,
        private readonly UserRepository    $userRepository,
    ) {}

    public function redeem(int $userId, string $voucherCode): UserVoucher
    {
        $voucher = $this->voucherRepository->findByCode($voucherCode);

        if (!$voucher) {
            throw new HttpException(404, 'Voucher tidak ditemukan atau tidak aktif');
        }

        return DB::transaction(function () use ($userId, $voucher) {
            // Lock user untuk mencegah concurrent updates
            $user = $this->userRepository->findByIdForUpdate($userId);

            if ($user->points_balance < $voucher->points_required) {
                throw new HttpException(422, "Points tidak cukup, dibutuhkan {$voucher->points_required} points");
            }
            // Kurangi points user
            $user->decrement('points_balance', $voucher->points_required);

            // Buat user voucher
            return $this->voucherRepository->createUserVoucher($user->id, $voucher->id);
        });
    }

    public function getUserVouchers(int $userId): Collection
    {
        return $this->voucherRepository->findUserVouchers($userId);
    }
}