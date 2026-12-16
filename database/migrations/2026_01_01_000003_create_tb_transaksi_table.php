<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->string('no_transaksi', 30)->unique();
            $table->unsignedBigInteger('id_user');
            $table->dateTime('waktu_transaksi')->index();
            $table->enum('jenis_layanan', ['dine_in', 'takeaway']);
            $table->unsignedBigInteger('total_bayar');
            $table->enum('metode_bayar', ['cash', 'qris']);
            $table->unsignedBigInteger('jumlah_dibayar');
            $table->unsignedBigInteger('kembalian')->default(0);
            $table->enum('status_transaksi', ['selesai', 'dibatalkan'])->default('selesai')->index();
            $table->text('catatan_koreksi')->nullable();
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
        Schema::dropIfExists('tb_transaksi');
    }
};
