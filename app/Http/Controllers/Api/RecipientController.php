<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recipient\CreateRecipientRequest;
use App\Services\RecipientService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecipientController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RecipientService $recipientService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $recipients = $this->recipientService->getAll($request->auth_user->id);

        return $this->success('Data recipient', $recipients);
    }

    public function store(CreateRecipientRequest $request): JsonResponse
    {
        $recipient = $this->recipientService->create(
            $request->auth_user->id,
            $request->validated()
        );

        return $this->success('Recipient berhasil ditambahkan', $recipient, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $recipient = $this->recipientService->getById($id, $request->auth_user->id);
        return $this->success('Detail recipient', $recipient);
    }
}