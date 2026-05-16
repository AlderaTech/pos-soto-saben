<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_stok_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->enum('tipe_pergerakan', ['masuk', 'keluar', 'penyesuaian', 'pembatalan']);
            $table->decimal('jumlah_bahan', 12, 3);
            $table->decimal('stok_sebelum', 12, 3);
            $table->decimal('stok_sesudah', 12, 3);
            $table->string('keterangan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok_bahan');
    }
};
