<?php

namespace App\Services;

use RuntimeException;

class KonflikPembayaranQrisKasir extends RuntimeException
{
    public function __construct(
        public readonly int $paymentId,
        public readonly string $errorCode = 'pending_digital_payment',
        ?string $message = null,
    ) {
        parent::__construct($message ?? 'Kasir masih memiliki pembayaran digital POS yang menunggu. Lanjutkan pembayaran tersebut atau tunggu statusnya sebelum memulai pembayaran atau transaksi baru.');
    }
}
