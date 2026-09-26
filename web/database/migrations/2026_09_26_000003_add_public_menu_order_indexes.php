<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table): void {
            $table->index(['status_aktif', 'nama', 'id'], 'menu_status_nama_public_index');
            $table->index(['kategori_menu_id', 'status_aktif', 'nama', 'id'], 'menu_kategori_status_nama_public_index');
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table): void {
            $table->dropIndex('menu_status_nama_public_index');
            $table->dropIndex('menu_kategori_status_nama_public_index');
        });
    }
};
