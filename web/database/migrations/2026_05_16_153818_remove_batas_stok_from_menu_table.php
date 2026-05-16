<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('menu', 'batas_stok_menu')) {
            Schema::table('menu', function (Blueprint $table): void {
                $table->dropColumn('batas_stok_menu');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('menu', 'batas_stok_menu')) {
            Schema::table('menu', function (Blueprint $table): void {
                $table->unsignedInteger('batas_stok_menu')->default(5)->after('stok_menu');
            });
        }
    }
};
