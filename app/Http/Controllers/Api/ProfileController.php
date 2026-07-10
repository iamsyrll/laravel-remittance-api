<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\SubmitProfileRequest;
use App\Traits\ApiResponse;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    public function submit(SubmitProfileRequest $request): JsonResponse
    {
        $user = $request->auth_user;

        $identityCardPath = $request->file('identity_card')
            ->store('kyc/identity_cards', 'local');

        $selfiePath = $request->file('selfie')
            ->store('kyc/selfies', 'local');

        try {
            $profile = $this->profileService->submit($user->id, [
                ...$request->validated(),
                'identity_card' => $identityCardPath,
                'selfie'        => $selfiePath,
            ]);
        } catch (\Throwable $e) {
            // Hapus file kalau proses gagal
            Storage::disk('local')->delete($identityCardPath);
            Storage::disk('local')->delete($selfiePath);

            throw $e;
        }

        return $this->success('Profil berhasil disubmit', [
            'id'              => $profile->id,
            'birth_date'      => $profile->birth_date,
            'nationality'     => $profile->nationality,
            'phone_number'    => $profile->phone_number,
            'identity_number' => $profile->identity_number,
            'address'         => $profile->address,
            'status'          => $profile->status,
            'identity_card'   => $this->profileService->generateSignedUrl($profile->identity_card),
            'selfie'          => $this->profileService->generateSignedUrl($profile->selfie),
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $profile = $this->profileService->getProfile($request->auth_user->id);

        return $this->success('Data profil', [
            'id'              => $profile->id,
            'birth_date'      => $profile->birth_date,
            'nationality'     => $profile->nationality,
            'phone_number'    => $profile->phone_number,
            'identity_number' => $profile->identity_number,
            'address'         => $profile->address,
            'status'          => $profile->status,
            'identity_card'   => $this->profileService->generateSignedUrl($profile->identity_card),
            'selfie'          => $this->profileService->generateSignedUrl($profile->selfie),
        ]);
    }
}