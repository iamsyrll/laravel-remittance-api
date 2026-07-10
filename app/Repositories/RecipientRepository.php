<?php

namespace App\Repositories;

use App\Models\Recipient;
use Illuminate\Database\Eloquent\Collection;

class RecipientRepository
{
    public function create(array $data): Recipient
    {
        return Recipient::create($data);
    }

    public function findByUserId(int $userId): Collection
    {
        return Recipient::where('user_id', $userId)->get();
    }

    public function findById(int $id, int $userId): ?Recipient
    {
        return Recipient::where('id', $id)
            ->where('user_id', $userId)
            ->with('country')
            ->first();
    }
}