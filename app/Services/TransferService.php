<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class TransferService
{
    public function transfer(array $data): array
    {
        Log::info('TransferService: hit transfer API', $data);

        // Simulasi delay transfer
        sleep(2);

        // throw new \Exception('Transfer API gagal: connection timeout'); // buaut simulasi gagal

        // Ganti bagian ini dengan real API nanti
        return [
            'status'       => 'success',
            'reference_id' => 'TRF-' . strtoupper(uniqid()),
            'message'      => 'Transfer berhasil diproses',
            'amount'       => $data['amount_foreign'],
            'currency'     => $data['currency_code'],
        ];
    }
}