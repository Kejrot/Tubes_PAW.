<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_penerimaan', function (Blueprint $table) {
            $table->decimal('berat_per_ekor_kg', 8, 3)->default(0);
            $table->decimal('harga_total', 14, 2)->default(0);
        });

        Schema::table('hasil_produksi', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_ekor')->default(0);
        });

        Schema::table('stok_produk', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_ekor')->nullable();
        });

        Schema::table('detail_penjualan', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_ekor')->default(0);
            $table->decimal('harga_per_ekor', 14, 2)->nullable();
        });

        Schema::table('penjualan', function (Blueprint $table) {
            $table->decimal('jumlah_dibayar', 14, 2)->default(0);
            $table->string('metode_pembayaran', 20)->nullable();
            $table->decimal('kembalian', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropColumn(['jumlah_dibayar', 'metode_pembayaran', 'kembalian']);
        });

        Schema::table('detail_penjualan', function (Blueprint $table) {
            $table->dropColumn(['jumlah_ekor', 'harga_per_ekor']);
        });

        Schema::table('stok_produk', function (Blueprint $table) {
            $table->dropColumn('jumlah_ekor');
        });

        Schema::table('hasil_produksi', function (Blueprint $table) {
            $table->dropColumn('jumlah_ekor');
        });

        Schema::table('detail_penerimaan', function (Blueprint $table) {
            $table->dropColumn(['berat_per_ekor_kg', 'harga_total']);
        });
    }
};
