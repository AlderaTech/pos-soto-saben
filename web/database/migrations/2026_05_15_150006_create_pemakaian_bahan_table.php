<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemakaian_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi')->cascadeOnDelete();
            $table->foreignId('rincian_transaksi_id')->constrained('rincian_transaksi')->cascadeOnDelete();
            $table->foreignId('bahan_id')->nullable()->constrained('bahan')->nullOnDelete();
            $table->string('nama_bahan');
            $table->decimal('jumlah_bahan', 12, 3);
            $table->string('satuan', 30);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bahan');
    }
};
