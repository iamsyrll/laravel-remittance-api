<?php

namespace App\Http\Requests\Transaction;

use App\Http\Requests\BaseRequest;

class CreateTransactionRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'recipient_id'    => 'required|integer|exists:m_recipients,id',
            'amount_idr'      => 'required|numeric|min:10000',
            'user_voucher_id' => 'nullable|integer|exists:t_user_vouchers,id',
        ];
    }
}