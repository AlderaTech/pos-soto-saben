<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_duitku', function (Blueprint $table): void {
            $table->foreignId('kasir_id')->nullable()->after('pesanan_online_id')->constrained('pengguna')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_duitku', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('kasir_id');
        });
    }
};
