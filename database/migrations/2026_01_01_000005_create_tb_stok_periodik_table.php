<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_stok_periodik', function (Blueprint $table) {
            $table->id('id_stok');
            $table->unsignedBigInteger('id_user');
            $table->date('tanggal_catat')->index();
            $table->string('nama_bahan', 120);
            $table->decimal('jumlah_stok', 10, 2);
            $table->string('satuan', 40);
            $table->enum('jenis_aktivitas', ['pembelian', 'stock_opname'])->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('tb_users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_stok_periodik');
    }
};
