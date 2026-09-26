<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_duitku', function (Blueprint $table): void {
            $table->string('idempotency_key', 32)->nullable()->after('kasir_id');
            $table->unique(['kasir_id', 'idempotency_key'], 'pembayaran_duitku_kasir_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_duitku', function (Blueprint $table): void {
            $table->dropUnique('pembayaran_duitku_kasir_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
