<?php

namespace App\Services;

use App\Jobs\ProcessTransfer;
use App\Models\Transaction;
use App\Repositories\RecipientRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Repositories\VoucherRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TransactionService
{
    public function __construct(
        private readonly TransactionRepository $transactionRepository,
        private readonly RecipientRepository   $recipientRepository,
        private readonly UserRepository        $userRepository,
        private readonly VoucherRepository     $voucherRepository,
        private readonly ExchangeRateService   $exchangeRateService,
    ) {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$isProduction = config('services.midtrans.is_production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    public function create(int $userId, array $data): Transaction
    {
        $recipient = $this->recipientRepository->findById($data['recipient_id'], $userId);

        if (!$recipient) {
            throw new HttpException(404, 'Recipient tidak ditemukan');
        }

        $exchangeRate   = $this->exchangeRateService->getRate($recipient->country_code);
        $amountIdr      = $data['amount_idr'];
        $discountAmount = 0;
        $expiryHours    = (int) env('TRANSACTION_EXPIRY_HOURS', 1);

        $transaction = DB::transaction(function () use (
            $userId,
            $data,
            $recipient,
            $exchangeRate,
            $amountIdr,
            $expiryHours,
            &$discountAmount,
            &$finalAmountIdr  // ← pass by reference
        ) {
            if (!empty($data['user_voucher_id'])) {
                $userVoucher = $this->voucherRepository->findActiveByIdAndUserId(
                    $data['user_voucher_id'],
                    $userId
                );

                if (!$userVoucher) {
                    throw new HttpException(404, 'Voucher tidak ditemukan atau sudah dipakai');
                }

                $discountAmount = $userVoucher->voucher->discount_amount;
            }

            $adminFee       = $recipient->country->admin_fee;
            $finalAmountIdr = max(0, $amountIdr - $discountAmount + $adminFee);
            $amountForeign  = ($amountIdr - $discountAmount) / $exchangeRate;
            $pointsEarned   = (int) floor(($amountIdr - $discountAmount) / 10000);

            return $this->transactionRepository->create([
                'user_id'          => $userId,
                'recipient_id'     => $recipient->id,
                'user_voucher_id'  => $data['user_voucher_id'] ?? null,
                'amount_idr'       => $amountIdr,
                'amount_foreign'   => $amountForeign,
                'exchange_rate'    => $exchangeRate,
                'currency_code'    => $recipient->country_code,
                'discount_applied' => $discountAmount,
                'admin_fee'        => $adminFee,
                'status'           => 'PENDING_PAYMENT',
                'points_earned'    => $pointsEarned,
                'expired_date'     => now()->addHours($expiryHours),
            ]);
        });

        // Hit Midtrans di luar DB transaction
        // karena tidak boleh HTTP call di dalam DB transaction
        try {
            $user      = $this->userRepository->findById($userId);
            $snapToken = Snap::getSnapToken([
                'transaction_details' => [
                    'order_id'     => $transaction->uuid,
                    'gross_amount' => (int) $finalAmountIdr,
                ],
                'customer_details' => [
                    'first_name' => $user->name,
                    'email'      => $user->email,
                ],
                'expiry' => [
                    'duration' => $expiryHours,
                    'unit'     => 'hour',
                ],
            ]);

            $paymentUrl = "https://app.sandbox.midtrans.com/snap/v2/vtweb/{$snapToken}";

            $this->transactionRepository->update($transaction, [
                'midtrans_order_id' => $transaction->uuid,
                'payment_url'       => $paymentUrl,
            ]);

        } catch (\Exception $e) {
            // Hapus transaksi kalau Midtrans gagal
            $transaction->delete();

            Log::error('Midtrans create payment gagal', [
                'error'          => $e->getMessage(),
                'transaction_id' => $transaction->id,
            ]);

            throw new HttpException(500, 'Gagal membuat pembayaran, silakan coba lagi');
        }

        return $transaction->fresh();
    }

    public function handleWebhook(array $payload): void
    {
        DB::transaction(function () use ($payload) {
            // Lock row dulu sebelum cek status
            $transaction = $this->transactionRepository->findByUuidWithLock($payload['order_id']);

            if (!$transaction) {
                Log::warning('Webhook: transaksi tidak ditemukan', [
                    'order_id' => $payload['order_id'],
                ]);
                return;
            }

            // Idempotency check — setelah di-lock, cek status
            if ($transaction->status !== 'PENDING_PAYMENT') {
                Log::warning('Webhook: transaksi sudah diproses', [
                    'order_id' => $payload['order_id'],
                    'status'   => $transaction->status,
                ]);
                return;
            }

            // Validasi expired
            if (now()->gt($transaction->expired_date)) {
                Log::warning('Webhook: transaksi sudah expired', [
                    'order_id' => $payload['order_id'],
                ]);

                $this->transactionRepository->update($transaction, [
                    'status' => 'FAILED',
                ]);
                return;
            }

            $midtransLogs   = $transaction->midtrans_logs ?? [];
            $midtransLogs[] = [
                'type'      => 'WEBHOOK',
                'payload'   => $payload,
                'status'    => 'SUCCESS',
                'timestamp' => now()->toDateTimeString(),
            ];

            $transactionStatus = $payload['transaction_status'];
            $fraudStatus       = $payload['fraud_status'] ?? null;

            if (
                $transactionStatus === 'settlement' ||
                ($transactionStatus === 'capture' && $fraudStatus === 'accept')
            ) {
                $this->transactionRepository->update($transaction, [
                    'status'        => 'PAID',
                    'midtrans_logs' => $midtransLogs,
                ]);

                ProcessTransfer::dispatch($transaction);

            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                $this->transactionRepository->update($transaction, [
                    'status'        => 'FAILED',
                    'midtrans_logs' => $midtransLogs,
                ]);
            }
        });
    }

    public function getAll(int $userId): Collection
    {
        return $this->transactionRepository->findByUserId($userId);
    }

    public function getById(int $id, int $userId): Transaction
    {
        $transaction = $this->transactionRepository->findById($id, $userId);

        if (!$transaction) {
            throw new HttpException(404, 'Transaksi tidak ditemukan');
        }

        return $transaction;
    }
}