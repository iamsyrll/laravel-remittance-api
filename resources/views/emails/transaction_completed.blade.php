<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; margin: 0;">
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background: #fff; border-radius: 8px; overflow: hidden;">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: #00BCD4; padding: 20px; text-align: center;">
                            <h2 style="color: white; margin: 0;">Transaksi Berhasil! 🎉</h2>
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px;">
                            <p>Halo <strong>{{ $transaction->user->name }}</strong>,</p>
                            <p>Transaksi pengiriman uang kamu telah berhasil diproses.</p>

                            <!-- Detail Table -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="background: #f9f9f9; border-radius: 8px;">
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Transaction ID</td>
                                    <td width="50%" align="right"><strong>{{ $transaction->uuid }}</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Jumlah Transfer</td>
                                    <td width="50%" align="right"><strong>IDR {{ number_format($transaction->amount_idr, 0, ',', '.') }}</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Biaya Admin</td>
                                    <td width="50%" align="right"><strong>IDR {{ number_format($transaction->admin_fee, 0, ',', '.') }}</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Diskon</td>
                                    <td width="50%" align="right"><strong>IDR {{ number_format($transaction->discount_applied, 0, ',', '.') }}</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Jumlah Diterima</td>
                                    <td width="50%" align="right"><strong>{{ $transaction->amount_foreign }} {{ $transaction->currency_code }}</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td width="50%" style="color: #666;">Penerima</td>
                                    <td width="50%" align="right"><strong>{{ $transaction->recipient->name }}</strong></td>
                                </tr>
                                <tr>
                                    <td width="50%" style="color: #666;">Points Didapat</td>
                                    <td width="50%" align="right"><strong style="color: #00BCD4;">+{{ $transaction->points_earned }} points</strong></td>
                                </tr>
                            </table>

                            <p style="margin-top: 20px;">Terima kasih telah menggunakan layanan Remittance APP!</p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px; text-align: center; color: #999; font-size: 12px; border-top: 1px solid #eee;">
                            <p style="margin: 0;">Email ini dikirim otomatis, mohon tidak membalas email ini.</p>
                            <p style="margin: 5px 0 0;">&copy; {{ date('Y') }} Remittance App. All rights reserved.</p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>