<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Recipient;
use App\Repositories\RecipientRepository;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RecipientService
{
    public function __construct(
        private readonly RecipientRepository $recipientRepository
    ) {}

    public function create(int $userId, array $data): Recipient
    {
        $country = Country::where('code', $data['country_code'])
            ->where('is_active', true)
            ->first();

        if (!$country) {
            throw new HttpException(404, 'Negara tidak ditemukan atau tidak aktif');
        }

        $extraDetails   = $data['extra_details'] ?? [];
        $requiredFields = $country->required_fields;

        if (!empty($requiredFields)) {
            foreach ($requiredFields as $fieldSchema) {
                $field    = $fieldSchema['field'];
                $required = $fieldSchema['required'];
                $type     = $fieldSchema['type'];
                $value    = $extraDetails[$field] ?? null;

                if ($required && empty($value)) {
                    throw new HttpException(422, "Field '{$field}' wajib diisi untuk negara {$country->name}");
                }

                if (!empty($value)) {
                    $this->validateType($field, $value, $type);
                }
            }
        }

        return $this->recipientRepository->create([
            'user_id'       => $userId,
            'country_code'  => $data['country_code'],
            'name'          => $data['name'],
            'bank_account'  => $data['bank_account'],
            'extra_details' => $extraDetails ?: null,
        ]);
    }

    public function getAll(int $userId): Collection
    {
        return $this->recipientRepository->findByUserId($userId);
    }

    public function getById(int $id, int $userId): Recipient
    {
        $recipient = $this->recipientRepository->findById($id, $userId);

        if (!$recipient) {
            throw new HttpException(404, 'Recipient tidak ditemukan');
        }

        return $recipient;
    }

    private function validateType(string $field, mixed $value, string $type): void
    {
        $valid = match($type) {
            'string'  => is_string($value),
            'integer' => is_int($value),
            'boolean' => is_bool($value),
            'numeric' => is_numeric($value),
            default   => true,
        };

        if (!$valid) {
            throw new HttpException(422, "Field '{$field}' harus bertipe {$type}");
        }
    }
}