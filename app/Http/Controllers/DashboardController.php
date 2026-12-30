<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\KematianAyam;
use App\Models\KondisiProduk;
use App\Models\Pelanggan;
use App\Models\PemakaianBahanBaku;
use App\Models\Penerimaan;
use App\Models\PengeluaranOperasional;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $role = auth()->user()->role;

        // DASHBOARD ADMIN
        if ($role === 'admin') {
            $ringkasanPenerimaan = DB::table('detail_penerimaan')
                ->join('penerimaan', 'detail_penerimaan.penerimaan_id', '=', 'penerimaan.id')
                ->select(
                    'penerimaan.supplier_id',
                    DB::raw('SUM(detail_penerimaan.berat_kg) as total_kg'),
                    DB::raw('SUM(CASE WHEN detail_penerimaan.berat_kg > 0 AND detail_penerimaan.harga_total > 0 THEN detail_penerimaan.harga_total ELSE 0 END) / NULLIF(SUM(CASE WHEN detail_penerimaan.berat_kg > 0 AND detail_penerimaan.harga_total > 0 THEN detail_penerimaan.berat_kg ELSE 0 END), 0) as harga_historis_per_kg')
                )
                ->groupBy('penerimaan.supplier_id');

            $perbandinganSupplier = DB::table('suppliers')
                ->leftJoinSub($ringkasanPenerimaan, 'ringkasan_penerimaan', function ($join) {
                    $join->on('suppliers.id', '=', 'ringkasan_penerimaan.supplier_id');
                })
                ->where(function ($query) {
                    $query->whereNotNull('suppliers.harga_per_kg')
                        ->orWhere('ringkasan_penerimaan.harga_historis_per_kg', '>', 0);
                })
                ->select(
                    'suppliers.nama_supplier',
                    DB::raw('COALESCE(ringkasan_penerimaan.total_kg, 0) as total_kg'),
                    DB::raw('COALESCE(suppliers.harga_per_kg, ringkasan_penerimaan.harga_historis_per_kg) as harga_per_kg')
                )
                ->orderBy('harga_per_kg')
                ->get();

            $data = [
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),

                'totalEkor' => BahanBaku::where('jenis_bahan', 'ayam_hidup')
                    ->sum('stok_ekor'),

                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),

                'totalSupplier' => Supplier::count(),

                'totalPelangganAktif' => Pelanggan::where('is_active', true)
                    ->count(),

                'totalPenerimaan' => Penerimaan::count(),

                'totalPenjualan' => Penjualan::count(),
                'perbandinganSupplier' => $perbandinganSupplier,
                'hargaSupplierTertinggi' => (float) ($perbandinganSupplier->max('harga_per_kg') ?? 0),

                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'admin.dashboard';
        }

        // DASHBOARD STAFF PRODUKSI
        elseif ($role === 'produksi') {
            $awalBulan = now()->startOfMonth()->toDateString();
            $akhirBulan = now()->endOfMonth()->toDateString();

            $data = [
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),
                'totalEkor' => BahanBaku::where('jenis_bahan', 'ayam_hidup')->sum('stok_ekor'),
                'totalAyamKg' => BahanBaku::where('jenis_bahan', 'ayam_hidup')->sum('stok_kg'),
                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),
                'totalProduksi' => Produksi::count(),
                'produksiHariIni' => Produksi::whereDate('tanggal', now()->toDateString())->count(),
                'produksiBulanIni' => Produksi::whereBetween('tanggal', [$awalBulan, $akhirBulan])->count(),
                'penerimaanBulanIni' => Penerimaan::whereBetween('tanggal', [$awalBulan, $akhirBulan])->count(),
                'ayamDiterimaBulanIni' => DB::table('detail_penerimaan')
                    ->join('penerimaan', 'detail_penerimaan.penerimaan_id', '=', 'penerimaan.id')
                    ->whereBetween('penerimaan.tanggal', [$awalBulan, $akhirBulan])
                    ->sum('detail_penerimaan.jumlah_ekor'),
                'beratProduksiBulanIni' => Produksi::whereBetween('tanggal', [$awalBulan, $akhirBulan])
                    ->sum('total_hasil_kg'),
                'ayamDipakaiBulanIni' => PemakaianBahanBaku::whereHas('produksi', function ($query) use ($awalBulan, $akhirBulan) {
                    $query->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
                })->sum('jumlah_ekor'),
                'beratAyamDipakaiBulanIni' => PemakaianBahanBaku::whereHas('produksi', function ($query) use ($awalBulan, $akhirBulan) {
                    $query->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
                })->sum('berat_kg'),
                'ayamMatiBulanIni' => KematianAyam::whereBetween('tanggal_catat', [$awalBulan, $akhirBulan])
                    ->sum('jumlah_mati'),
                'produksiTerbaru' => Produksi::with([
                    'hasilProduksi.produk',
                    'pemakaianBahanBaku.bahanBaku',
                ])
                    ->latest('tanggal')
                    ->take(5)
                    ->get(),
                'stokProdukRingkas' => StokProduk::with('produk')
                    ->where('jumlah_kg', '>', 0)
                    ->orderByDesc('jumlah_kg')
                    ->take(8)
                    ->get(),

                'totalProdukBermasalah' => KondisiProduk::where('status_penanganan', 'menunggu')->count(),
                'totalBarangRusak' => KondisiProduk::count(),
                'produkRusakTerbaru' => KondisiProduk::with('hasilProduksi.produk')
                    ->latest('tanggal_catat')
                    ->take(5)
                    ->get(),

                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'produksi.dashboard';
        }

        // DASHBOARD OWNER
        elseif ($role === 'owner') {
            $filter = $request->validate([
                'periode' => 'nullable|in:bulan,hari',
                'bulan' => 'nullable|date_format:Y-m',
                'tanggal' => 'nullable|date_format:Y-m-d',
            ]);

            $periode = $filter['periode'] ?? 'bulan';
            $bulan = Carbon::createFromFormat(
                '!Y-m',
                $filter['bulan'] ?? now()->format('Y-m')
            );
            $tanggal = Carbon::parse($filter['tanggal'] ?? now()->toDateString());
            $tanggalMulai = $periode === 'hari' ? $tanggal->copy() : $bulan->copy()->startOfMonth();
            $tanggalAkhir = $periode === 'hari' ? $tanggal->copy() : $bulan->copy()->endOfMonth();

            $penjualanQuery = Penjualan::whereBetween('tanggal', [
                $tanggalMulai->toDateString(),
                $tanggalAkhir->toDateString(),
            ]);

            if ($periode === 'hari') {
                $chartLabels = range(0, 23);
                $chartValues = array_fill(0, 24, 0);
                $penjualanPerJam = $penjualanQuery->get(['created_at', 'total_harga'])
                    ->groupBy(fn ($penjualan) => Carbon::parse($penjualan->created_at)->format('G'));

                foreach ($penjualanPerJam as $jam => $penjualan) {
                    $chartValues[(int) $jam] = (float) $penjualan->sum('total_harga');
                }
            } else {
                $chartLabels = range(1, $bulan->daysInMonth);
                $chartValues = array_fill(0, $bulan->daysInMonth, 0);
                $penjualanPerHari = $penjualanQuery
                    ->select('tanggal', DB::raw('SUM(total_harga) as total'))
                    ->groupBy('tanggal')
                    ->pluck('total', 'tanggal');

                foreach ($penjualanPerHari as $hari => $total) {
                    $chartValues[(int) Carbon::parse($hari)->format('j') - 1] = (float) $total;
                }
            }

            $produkTerlaris = DB::table('detail_penjualan')
                ->join('penjualan', 'detail_penjualan.penjualan_id', '=', 'penjualan.id')
                ->join('produk', 'detail_penjualan.produk_id', '=', 'produk.id')
                ->whereBetween('penjualan.tanggal', [
                    $tanggalMulai->toDateString(),
                    $tanggalAkhir->toDateString(),
                ])
                ->select(
                    'produk.nama_produk',
                    DB::raw('SUM(detail_penjualan.jumlah_kg) as total_kg'),
                    DB::raw('SUM(detail_penjualan.subtotal) as total_penjualan')
                )
                ->groupBy('produk.id', 'produk.nama_produk')
                ->orderByDesc('total_kg')
                ->limit(5)
                ->get();

            $stokAyamMenipis = BahanBaku::where('jenis_bahan', 'ayam_hidup')
                ->where('batas_minimum_ekor', '>', 0)
                ->whereColumn('stok_ekor', '<=', 'batas_minimum_ekor')
                ->get();

            $stokProdukMenipis = Produk::withSum(
                'stokProduk as total_stok_kg',
                'jumlah_kg'
            )->get()->filter(function ($produk) {
                return $produk->batas_minimum_kg > 0 &&
                    ($produk->total_stok_kg ?? 0) <= $produk->batas_minimum_kg;
            });

            $data = [
                'periode' => $periode,
                'bulanTerpilih' => $bulan->format('Y-m'),
                'tanggalTerpilih' => $tanggal->toDateString(),
                'labelPeriodePenjualan' => $periode === 'hari'
                    ? $tanggal->format('d/m/Y')
                    : $bulan->format('m/Y'),
                'totalPenjualanBulanIni' => $penjualanQuery->sum('total_harga'),
                'totalPengeluaranBulanIni' => PengeluaranOperasional::whereBetween('tanggal', [
                    $tanggalMulai->toDateString(),
                    $tanggalAkhir->toDateString(),
                ])
                    ->sum('jumlah'),
                'chartLabels' => $chartLabels,
                'chartValues' => $chartValues,
                'produkTerlaris' => $produkTerlaris,
                'stokAyamMenipis' => $stokAyamMenipis,
                'stokProdukMenipis' => $stokProdukMenipis,
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),
                'totalEkor' => BahanBaku::sum('stok_ekor'),
                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),
                'totalProduksi' => Produksi::count(),

                'totalProdukBermasalah' => KondisiProduk::whereIn(
                    'status_penanganan',
                    ['menunggu', 'diolah_ulang']
                )->count(),

                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'owner.dashboard';
        } else {
            abort(403);
        }

        return view($view, $data);
    }
}
