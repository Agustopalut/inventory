<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stok_opname_detail_pending', function (Blueprint $table) {
            $table->id("id_opname_detail_pending")->autoIncrement();

            $table->unsignedBigInteger('id_barang');
            $table->foreign('id_barang')
            ->references('id_barang')
            ->on('barang_master');

            $table->string('kd_barang_masuk');
            $table->foreign('kd_barang_masuk')
                ->references('kd_barang_masuk')
                ->on('barang_masuk')
                ->restrictOnDelete();

            $table->decimal('stok_fisik',10,2)->default(0);
            $table->decimal('stok_sistem',10,2)->default(0);

            $table->string('kd_opname_pending');
            $table->foreign('kd_opname_pending')
            ->references('kd_opname_pending')
            ->on('stok_opname_header_pending');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_opname_detail_pending');
    }
};
