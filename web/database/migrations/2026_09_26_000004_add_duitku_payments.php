<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_online', function (Blueprint $table): void {
            $table->string('email', 50)->nullable()->after('nomor_telepon');
        });

        Schema::table('transaksi', function (Blueprint $table): void {
            $table->string('metode_pembayaran', 32)->default('tunai')->change();
            $table->string('status', 32)->default('selesai')->change();
        });

        Schema::create('pembayaran_duitku', function (Blueprint $table): void {
            $table->id();
            $table->string('merchant_order_id', 50)->unique();
            $table->string('reference', 255)->nullable()->unique();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->nullOnDelete();
            $table->foreignId('pesanan_online_id')->nullable()->constrained('pesanan_online')->nullOnDelete();
            $table->string('jenis', 24);
            $table->string('metode', 24);
            $table->char('request_hash', 64)->nullable()->index();
            $table->string('payment_code', 16)->nullable();
            $table->string('status', 24)->default('pending');
            $table->decimal('amount', 12, 2);
            $table->text('qr_string')->nullable();
            $table->text('payment_url')->nullable();
            $table->string('publisher_order_id', 255)->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('status_checked_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['pesanan_online_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_duitku');

        DB::table('transaksi')->where('status', 'menunggu_pembayaran')->update(['status' => 'dibatalkan']);
        DB::table('transaksi')->where('metode_pembayaran', 'duitku')->update(['metode_pembayaran' => 'qris']);

        Schema::table('transaksi', function (Blueprint $table): void {
            $table->enum('metode_pembayaran', ['tunai', 'qris', 'debit'])->default('tunai')->change();
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai')->change();
        });

        Schema::table('pesanan_online', function (Blueprint $table): void {
            $table->dropColumn('email');
        });
    }
};
