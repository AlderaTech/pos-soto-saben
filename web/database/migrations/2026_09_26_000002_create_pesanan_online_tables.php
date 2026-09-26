<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_online', function (Blueprint $table): void {
            $table->id();
            $table->string('kode')->unique();
            $table->char('token_hash', 64)->unique();
            $table->string('nama', 120);
            $table->string('nomor_telepon', 32);
            $table->dateTime('jadwal_ambil');
            $table->text('catatan')->nullable();
            $table->string('status', 32)->default('menunggu_verifikasi');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total_bayar', 12, 2);
            $table->foreignId('diterima_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->dateTime('diterima_pada')->nullable();
            $table->dateTime('kedaluwarsa_pada')->nullable();
            $table->string('alasan_penolakan')->nullable();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->nullOnDelete();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->index(['status', 'jadwal_ambil']);
            $table->index(['status', 'kedaluwarsa_pada']);
            $table->index(['status', 'dibuat_pada', 'id']);
        });

        Schema::create('rincian_pesanan_online', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pesanan_online_id')->constrained('pesanan_online')->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained('menu')->nullOnDelete();
            $table->string('nama_menu');
            $table->decimal('harga_jual', 12, 2);
            $table->unsignedInteger('jumlah');
            $table->decimal('subtotal', 12, 2);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->index(['pesanan_online_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_pesanan_online');
        Schema::dropIfExists('pesanan_online');
    }
};
