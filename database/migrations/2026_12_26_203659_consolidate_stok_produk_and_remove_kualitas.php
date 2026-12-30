
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Gabungkan seluruh stok berdasarkan produk
        $produkIds = DB::table('stok_produk')
            ->distinct()
            ->pluck('produk_id');

        foreach ($produkIds as $produkId) {

            $rows = DB::table('stok_produk')
                ->where('produk_id', $produkId)
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                continue;
            }

            // Jumlahkan stok Normal dan Menurun
            $totalStok = $rows->sum(function ($row) {
                return (float) $row->jumlah_kg;
            });

            // Pertahankan baris pertama
            $idUtama = $rows->first()->id;

            DB::table('stok_produk')
                ->where('id', $idUtama)
                ->update([
                    'jumlah_kg' => $totalStok,
                    'updated_at' => now(),
                ]);

            // Hapus baris duplikat setelah stok dijumlahkan
            $idDuplikat = $rows->skip(1)->pluck('id');

            if ($idDuplikat->isNotEmpty()) {
                DB::table('stok_produk')
                    ->whereIn('id', $idDuplikat)
                    ->delete();
            }
        }

        // Hapus unique index lama
        Schema::table('stok_produk', function (Blueprint $table) {
            $table->dropUnique('stok_produk_produk_id_kualitas_unique');
        });

        // Hapus kolom kualitas dan buat produk_id menjadi unik
        Schema::table('stok_produk', function (Blueprint $table) {
            $table->dropColumn('kualitas');
            $table->unique('produk_id');
        });
    }

    public function down(): void
    {
        Schema::table('stok_produk', function (Blueprint $table) {
            $table->dropUnique('stok_produk_produk_id_unique');
        });

        Schema::table('stok_produk', function (Blueprint $table) {
            $table->enum('kualitas', ['normal', 'menurun'])
                ->default('normal')
                ->after('produk_id');

            $table->unique(['produk_id', 'kualitas']);
        });
    }
};
