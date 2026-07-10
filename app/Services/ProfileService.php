<?php

namespace App\Services;

use App\Models\UserProfile;
use App\Repositories\ProfileRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProfileService
{
    public function __construct(
        private readonly ProfileRepository $profileRepository
    ) {}

    public function submit(int $userId, array $data): UserProfile
    {
        $existing = $this->profileRepository->findByUserId($userId);

        if ($existing && $existing->status === 'VERIFIED') {
            throw new HttpException(403, 'Profil sudah terverifikasi, tidak bisa diubah');
        }

        if ($existing) {
            Storage::disk('local')->delete($existing->identity_card);
            Storage::disk('local')->delete($existing->selfie);

            return $this->profileRepository->update($existing, $data);
        }

        return $this->profileRepository->create([
            ...$data,
            'user_id' => $userId,
            'status'  => 'PENDING',
        ]);
    }

    public function getProfile(int $userId): UserProfile
    {
        $profile = $this->profileRepository->findByUserId($userId);

        if (!$profile) {
            throw new HttpException(404, 'Profil tidak ditemukan');
        }

        return $profile;
    }

    public function generateSignedUrl(string $path): string
    {
        return URL::temporarySignedRoute(
            'files.show',
            now()->addMinutes(5),
            ['path' => base64_encode($path)]
        );
    }
}