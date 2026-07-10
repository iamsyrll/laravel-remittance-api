<?php

namespace App\Jobs;

use App\Mail\TransactionCompleted;
use App\Models\Transaction;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Repositories\VoucherRepository;
use App\Services\TransferService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ProcessTransfer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $backoff = 10;

    public function __construct(
        private readonly Transaction $transaction
    ) {}

    public function handle(
        TransferService       $transferService,
        TransactionRepository $transactionRepository,
        UserRepository        $userRepository,
        VoucherRepository     $voucherRepository,
    ): void {
        Log::info('ProcessTransfer: mulai proses transfer', [
            'transaction_id' => $this->transaction->id,
            'uuid'           => $this->transaction->uuid,
        ]);

        // Cek apakah transfer sudah pernah sukses sebelumnya
        $existingLogs = $this->transaction->transfer_logs ?? [];
        foreach ($existingLogs as $log) {
            if ($log['status'] === 'SUCCESS') {
                Log::warning('ProcessTransfer: transfer sudah pernah sukses, skip', [
                    'transaction_id' => $this->transaction->id,
                ]);
                return;
            }
        }

        $transactionRepository->update($this->transaction, [
            'status' => 'PROCESSING',
        ]);

        try {
            $response = $transferService->transfer([
                'amount_foreign' => $this->transaction->amount_foreign,
                'currency_code'  => $this->transaction->currency_code,
                'recipient_id'   => $this->transaction->recipient_id,
                'uuid'           => $this->transaction->uuid,
            ]);

            $transferLogs   = $this->transaction->transfer_logs ?? [];
            $transferLogs[] = [
                'type'      => 'TRANSFER_RESPONSE',
                'payload'   => $response,
                'status'    => 'SUCCESS',
                'timestamp' => now()->toDateTimeString(),
            ];

            DB::transaction(function () use (
                $transactionRepository,
                $userRepository,
                $voucherRepository,
                $transferLogs
            ) {
                $transactionRepository->update($this->transaction, [
                    'status'        => 'COMPLETED',
                    'transfer_logs' => $transferLogs,
                ]);

                $user = $userRepository->findById($this->transaction->user_id);
                // nambahin point buat user kalau kelar.
                $user->increment('points_balance', $this->transaction->points_earned);

                if ($this->transaction->user_voucher_id) {
                    $voucherRepository->markAsUsed($this->transaction->user_voucher_id);
                }
            });

            $transaction = $this->transaction->fresh()->load(['user', 'recipient']);

            //Kirim email pakai queue
            Mail::to($transaction->user->email)
                ->queue(new TransactionCompleted($transaction));

            Log::info('Email notifikasi terkirim', [
                'transaction_id' => $this->transaction->id,
                'email'          => $transaction->user->email,
            ]);

            Log::info('ProcessTransfer: transfer berhasil', [
                'transaction_id' => $this->transaction->id,
                'reference_id'   => $response['reference_id'],
            ]);

        } catch (\Exception $e) {
            $transferLogs   = $this->transaction->transfer_logs ?? [];
            $transferLogs[] = [
                'type'      => 'TRANSFER_RESPONSE',
                'payload'   => ['error' => $e->getMessage()],
                'status'    => 'FAILED',
                'timestamp' => now()->toDateTimeString(),
            ];

            $transactionRepository->update($this->transaction, [
                'transfer_logs' => $transferLogs,
            ]);

            Log::error('ProcessTransfer: transfer gagal', [
                'transaction_id' => $this->transaction->id,
                'error'          => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ProcessTransfer: semua retry gagal', [
            'transaction_id' => $this->transaction->id,
            'error'          => $e->getMessage(),
        ]);

        $transactionRepository = app(TransactionRepository::class);
        $transactionRepository->update($this->transaction, [
            'status' => 'ADMIN_REVIEW',
        ]);
    }
}