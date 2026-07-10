<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Voucher\RedeemVoucherRequest;
use App\Traits\ApiResponse;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly VoucherService $voucherService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $vouchers = $this->voucherService->getUserVouchers($request->auth_user->id);

        return $this->success('Data voucher', $vouchers);
    }

    public function redeem(RedeemVoucherRequest $request): JsonResponse
    {
        $userVoucher = $this->voucherService->redeem(
            $request->auth_user->id,
            $request->voucher_code
        );

        return $this->success('Voucher berhasil diredeem', $userVoucher, 201);
    }
}