<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PaymentSimulator
{
    public function generateQrCode(string $invoiceNumber, float $amount): string
    {
        $qrContent = "QRIS|{$invoiceNumber}|{$amount}";
        return QrCode::format('png')->size(300)->generate($qrContent);
    }

    public function generateQrCodeDataUri(string $invoiceNumber, float $amount): string
    {
        $qrContent = "QRIS|{$invoiceNumber}|{$amount}";
        return QrCode::format('png')->size(300)->generate($qrContent);
    }
}
