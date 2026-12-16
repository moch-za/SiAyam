<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_menu', function (Blueprint $table) {
            $table->id('id_menu');
            $table->string('nama_menu', 120);
            $table->enum('kategori', ['Paket Ayam', 'Tambahan', 'Minuman']);
            $table->unsignedBigInteger('harga');
            $table->boolean('punya_varian_sambal')->default(false);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_menu');
    }
};
