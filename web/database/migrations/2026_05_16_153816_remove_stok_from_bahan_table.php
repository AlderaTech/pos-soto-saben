<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('bahan', 'stok_bahan')) {
            Schema::table('bahan', function (Blueprint $table): void {
                $table->dropColumn('stok_bahan');
            });
        }

        if (Schema::hasColumn('bahan', 'batas_stok_bahan')) {
            Schema::table('bahan', function (Blueprint $table): void {
                $table->dropColumn('batas_stok_bahan');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('bahan', 'stok_bahan')) {
            Schema::table('bahan', function (Blueprint $table): void {
                $table->decimal('stok_bahan', 12, 3)->default(0)->after('satuan');
            });
        }

        if (! Schema::hasColumn('bahan', 'batas_stok_bahan')) {
            Schema::table('bahan', function (Blueprint $table): void {
                $table->decimal('batas_stok_bahan', 12, 3)->default(0)->after('stok_bahan');
            });
        }
    }
};
