<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\CreateTransactionRequest;
use App\Traits\ApiResponse;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $transactions = $this->transactionService->getAll($request->auth_user->id);

        return $this->success('Data transaksi', $transactions);
    }

    public function store(CreateTransactionRequest $request): JsonResponse
    {
        $transaction = $this->transactionService->create(
            $request->auth_user->id,
            $request->validated()
        );

        return $this->success('Transaksi berhasil dibuat', $transaction, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaction = $this->transactionService->getById($id, $request->auth_user->id);

        return $this->success('Detail transaksi', $transaction);
    }
}