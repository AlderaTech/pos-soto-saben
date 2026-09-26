<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->index('tanggal_transaksi', 'transaksi_tanggal_transaksi_index');
            $table->index(['pengguna_id', 'tanggal_transaksi'], 'transaksi_pengguna_tanggal_index');
            $table->index(['status', 'tanggal_transaksi'], 'transaksi_status_tanggal_index');
        });

        Schema::table('rincian_transaksi', function (Blueprint $table): void {
            $table->index(['transaksi_id', 'nama_menu'], 'rincian_transaksi_transaksi_nama_index');
        });
    }

    public function down(): void
    {
        Schema::table('rincian_transaksi', function (Blueprint $table): void {
            $table->dropIndex('rincian_transaksi_transaksi_nama_index');
        });

        Schema::table('transaksi', function (Blueprint $table): void {
            $table->dropIndex('transaksi_tanggal_transaksi_index');
            $table->dropIndex('transaksi_pengguna_tanggal_index');
            $table->dropIndex('transaksi_status_tanggal_index');
        });
    }
};
