<?php

namespace App\Http\Requests\Voucher;

use App\Http\Requests\BaseRequest;

class RedeemVoucherRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'voucher_code' => 'required|string|exists:m_vouchers,code',
        ];
    }
}