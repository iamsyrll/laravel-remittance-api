<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireTransactions extends Command
{
    protected $signature   = 'transactions:expire';
    protected $description = 'Expire transaksi yang sudah melewati batas waktu dan reset yang stuck';

    public function handle(): void
    {
        $this->expirePendingTransactions();
        $this->resetStuckTransactions();
    }

    private function expirePendingTransactions(): void
    {
        $expired = Transaction::where('status', 'PENDING_PAYMENT')
            ->where('expired_date', '<', now())
            ->get();

        if ($expired->isEmpty()) {
            $this->info('Tidak ada transaksi yang expired');
            return;
        }

        foreach ($expired as $transaction) {
            $transaction->update(['status' => 'FAILED']);

            Log::info('Transaksi expired', [
                'transaction_id' => $transaction->id,
                'uuid'           => $transaction->uuid,
                'expired_date'   => $transaction->expired_date,
            ]);
        }

        $this->info("Berhasil expire {$expired->count()} transaksi");

        Log::info('ExpireTransactions selesai', [
            'total' => $expired->count(),
        ]);
    }

    private function resetStuckTransactions(): void
    {
        // Transaksi stuck di PROCESSING lebih dari 30 menit
        $stuck = Transaction::where('status', 'PROCESSING')
            ->where('updated_at', '<', now()->subMinutes(30))
            ->get();

        if ($stuck->isEmpty()) {
            $this->info('Tidak ada transaksi yang stuck');
            return;
        }

        foreach ($stuck as $transaction) {
            $transaction->update(['status' => 'ADMIN_REVIEW']);

            Log::warning('Transaksi stuck di PROCESSING, pindah ke ADMIN_REVIEW', [
                'transaction_id' => $transaction->id,
                'uuid'           => $transaction->uuid,
                'updated_at'     => $transaction->updated_at,
            ]);
        }

        $this->info("Berhasil reset {$stuck->count()} transaksi stuck");

        Log::info('ResetStuckTransactions selesai', [
            'total' => $stuck->count(),
        ]);
    }
}