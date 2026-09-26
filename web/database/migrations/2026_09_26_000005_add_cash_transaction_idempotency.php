<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->string('idempotency_key', 32)->nullable()->after('status');
            $table->char('request_hash', 64)->nullable()->after('idempotency_key');
            $table->unique(['pengguna_id', 'idempotency_key'], 'transaksi_pengguna_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table): void {
            $table->dropUnique('transaksi_pengguna_idempotency_unique');
            $table->dropColumn(['idempotency_key', 'request_hash']);
        });
    }
};
