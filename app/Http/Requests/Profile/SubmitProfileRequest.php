<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\BaseRequest;
use Override;

class SubmitProfileRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'birth_date'      => 'required|date|before_or_equal:' . now()->subYears(17)->format('Y-m-d'),
            'nationality'     => 'required|string',
            'phone_number'    => 'required|string',
            'identity_number' => 'required|string',
            'address'         => 'required|string',
            'identity_card'   => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'selfie'          => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }

    #[Override]
    public function messages()
    {
        return [
            'birth_date.before_or_equal' => 'Minimum age 17',
        ];
    }
}