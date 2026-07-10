<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Midtrans\Notification;
use Midtrans\Config;

class WebhookController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TransactionService $transactionService
    ) {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$isProduction = config('services.midtrans.is_production');
    }

    public function midtrans(Request $request): JsonResponse
    {
        try {
            // Verifikasi signature dari Midtrans
            $notification = new Notification();

            $payload = [
                'order_id'          => $notification->order_id,
                'transaction_status'=> $notification->transaction_status,
                'fraud_status'      => $notification->fraud_status,
                'payment_type'      => $notification->payment_type,
                'gross_amount'      => $notification->gross_amount,
                'signature_key'     => $notification->signature_key,
            ];

            Log::info('Midtrans webhook diterima', $payload);

            $this->transactionService->handleWebhook($payload);

            return $this->success('Webhook berhasil diproses');

        } catch (\Exception $e) {
            Log::error('Midtrans webhook gagal', [
                'error' => $e->getMessage(),
            ]);

            return $this->error('Webhook gagal diproses', null, 500);
        }
    }
}