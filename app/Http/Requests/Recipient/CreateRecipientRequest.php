<?php

namespace App\Http\Requests\Recipient;

use App\Http\Requests\BaseRequest;

class CreateRecipientRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'country_code' => 'required|string|exists:m_countries,code',
            'name'         => 'required|string',
            'bank_account' => 'required|string',
            'extra_details'=> 'nullable|array',
        ];
    }
}