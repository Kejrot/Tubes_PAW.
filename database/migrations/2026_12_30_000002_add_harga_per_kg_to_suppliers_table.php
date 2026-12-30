<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('harga_per_kg', 14, 2)->nullable();
        });

        $supplierIds = DB::table('suppliers')->pluck('id');

        foreach ($supplierIds as $supplierId) {
            $hargaPerKg = DB::table('detail_penerimaan')
                ->join('penerimaan', 'detail_penerimaan.penerimaan_id', '=', 'penerimaan.id')
                ->where('penerimaan.supplier_id', $supplierId)
                ->where('detail_penerimaan.berat_kg', '>', 0)
                ->where('detail_penerimaan.harga_total', '>', 0)
                ->selectRaw('SUM(detail_penerimaan.harga_total) / SUM(detail_penerimaan.berat_kg) as harga_per_kg')
                ->value('harga_per_kg');

            if ($hargaPerKg !== null) {
                DB::table('suppliers')
                    ->where('id', $supplierId)
                    ->update(['harga_per_kg' => round((float) $hargaPerKg, 2)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('harga_per_kg');
        });
    }
};
