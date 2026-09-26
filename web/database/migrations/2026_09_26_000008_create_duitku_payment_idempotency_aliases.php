<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_duitku_idempotensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasir_id')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('pembayaran_duitku_id')->constrained('pembayaran_duitku')->cascadeOnDelete();
            $table->string('idempotency_key', 32);
            $table->char('request_hash', 64);
            $table->timestamps();
            $table->unique(['kasir_id', 'idempotency_key'], 'pembayaran_duitku_idempotensi_kasir_key_unique');
            $table->index('pembayaran_duitku_id', 'pembayaran_duitku_idempotensi_payment_index');
        });

        DB::table('pembayaran_duitku')
            ->whereNotNull('kasir_id')
            ->whereNotNull('idempotency_key')
            ->whereNotNull('request_hash')
            ->orderBy('id')
            ->chunkById(500, function ($pembayaran): void {
                $now = now();
                DB::table('pembayaran_duitku_idempotensi')->insert(
                    $pembayaran->map(fn ($item): array => [
                        'kasir_id' => $item->kasir_id,
                        'pembayaran_duitku_id' => $item->id,
                        'idempotency_key' => $item->idempotency_key,
                        'request_hash' => $item->request_hash,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all(),
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_duitku_idempotensi');
    }
};
