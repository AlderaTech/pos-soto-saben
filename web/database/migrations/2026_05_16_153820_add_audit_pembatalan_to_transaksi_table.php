<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->foreignId('dibatalkan_oleh')->nullable()->after('status')->constrained('pengguna')->nullOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable()->after('dibatalkan_oleh');
            $table->text('alasan_pembatalan')->nullable()->after('dibatalkan_pada');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibatalkan_oleh');
            $table->dropColumn(['dibatalkan_pada', 'alasan_pembatalan']);
        });
    }
};
