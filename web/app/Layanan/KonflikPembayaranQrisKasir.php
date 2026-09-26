<?php

namespace App\Layanan;

use RuntimeException;

class KonflikPembayaranQrisKasir extends RuntimeException
{
    public function __construct(
        public readonly int $paymentId,
        public readonly string $errorCode = 'pending_qris_payment',
        ?string $message = null,
    ) {
        parent::__construct($message ?? 'Kasir masih memiliki pembayaran QRIS POS yang menunggu. Lanjutkan pembayaran tersebut atau tunggu statusnya sebelum memulai pembayaran atau transaksi baru.');
    }
}
