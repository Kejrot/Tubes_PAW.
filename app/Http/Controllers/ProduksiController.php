<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\HasilProduksi;
use App\Models\PemakaianBahanBaku;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProduksiController extends Controller
{
    public function index()
    {
        $items = Produksi::with([
            'hasilProduksi.produk',
            'pemakaianBahanBaku.bahanBaku',
        ])
            ->latest()
            ->paginate(15);

        return view('produksi_data.index', compact('items'));
    }

    public function create()
    {
        $bahan = BahanBaku::where('jenis_bahan', 'ayam_hidup')
            ->orderBy('nama_bahan')
            ->get();
        $produk = Produk::all();

        return view('produksi_data.create', compact('bahan', 'produk'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',

            'bahan_baku_id' => 'required|exists:bahan_baku,id',
            'jumlah_ekor' => 'required|integer|min:1',

            'produk_id' => 'required|array|min:1',
            'produk_id.*' => 'required|distinct|exists:produk,id',

            'berat_hasil_kg' => 'required|array|min:1',
            'berat_hasil_kg.*' => 'required|numeric|min:0.01',
            'jumlah_ekor_hasil' => 'nullable|array',
            'jumlah_ekor_hasil.*' => 'nullable|integer|min:0',

            'target_produksi_kg' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $jumlahEkorHasil = $data['jumlah_ekor_hasil']
            ?? array_fill(0, count($data['produk_id']), 0);

        if (
            count($data['produk_id']) !== count($data['berat_hasil_kg']) ||
            count($data['produk_id']) !== count($jumlahEkorHasil)
        ) {
            throw ValidationException::withMessages([
                'produk_id' => 'Jumlah jenis produk, berat, dan jumlah ekor hasil produksi tidak sesuai.',
            ]);
        }

        DB::transaction(function () use ($data, $jumlahEkorHasil) {

            $bahan = BahanBaku::whereKey($data['bahan_baku_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Memeriksa ketersediaan stok ekor
            if ($bahan->stok_ekor < $data['jumlah_ekor']) {
                throw ValidationException::withMessages([
                    'jumlah_ekor' => 'Stok ayam dalam satuan ekor tidak mencukupi.',
                ]);
            }

            $beratPerEkor = $bahan->stok_ekor > 0
                ? (float) $bahan->stok_kg / (int) $bahan->stok_ekor
                : 0;
            $totalBahan = round($beratPerEkor * (int) $data['jumlah_ekor'], 2);

            if ($totalBahan <= 0 || $bahan->stok_kg < $totalBahan) {
                throw ValidationException::withMessages([
                    'jumlah_ekor' => 'Berat rata-rata ayam tidak tersedia atau stok kg tidak mencukupi.',
                ]);
            }

            $totalAyamUtuh = 0;
            foreach ($data['produk_id'] as $index => $produkId) {
                $produk = Produk::findOrFail($produkId);
                $isAyamUtuh = mb_strtolower(trim($produk->nama_produk)) === 'ayam utuh'
                    || mb_strtolower(trim($produk->kategori ?? '')) === 'utuh';
                $jumlahEkorProduk = (int) ($jumlahEkorHasil[$index] ?? 0);

                if ($isAyamUtuh && $jumlahEkorProduk < 1) {
                    throw ValidationException::withMessages([
                        'jumlah_ekor_hasil.'.$index => 'Jumlah ekor hasil ayam utuh wajib diisi.',
                    ]);
                }

                if (! $isAyamUtuh && $jumlahEkorProduk !== 0) {
                    throw ValidationException::withMessages([
                        'jumlah_ekor_hasil.'.$index => 'Jumlah ekor hanya dapat diisi untuk produk ayam utuh.',
                    ]);
                }

                $totalAyamUtuh += $jumlahEkorProduk;
            }

            if ($totalAyamUtuh > (int) $data['jumlah_ekor']) {
                throw ValidationException::withMessages([
                    'jumlah_ekor_hasil' => 'Jumlah ayam utuh hasil produksi melebihi ayam yang digunakan.',
                ]);
            }

            $totalHasil = array_sum($data['berat_hasil_kg']);

            $yield = ($totalHasil / $totalBahan) * 100;

            // Membuat data produksi
            $produksi = Produksi::create([
                'kode_produksi' => 'PRD-'.now()->format('YmdHis'),
                'user_id' => auth()->id(),
                'tanggal' => $data['tanggal'],
                'target_produksi_kg' => $data['target_produksi_kg'] ?? 0,
                'total_bahan_kg' => $totalBahan,
                'total_hasil_kg' => $totalHasil,
                'yield_persen' => round($yield, 2),
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            // Mencatat pemakaian bahan baku
            PemakaianBahanBaku::create([
                'produksi_id' => $produksi->id,
                'bahan_baku_id' => $bahan->id,
                'jumlah_ekor' => $data['jumlah_ekor'],
                'berat_kg' => $totalBahan,
            ]);

            // Mengurangi stok ekor dan kg sekaligus
            $bahan->decrement('stok_ekor', $data['jumlah_ekor']);
            $bahan->decrement('stok_kg', $totalBahan);

            // Menyimpan semua jenis hasil produksi
            foreach ($data['produk_id'] as $index => $produkId) {

                $beratHasil = $data['berat_hasil_kg'][$index];
                $jumlahEkorProduk = (int) ($jumlahEkorHasil[$index] ?? 0);

                HasilProduksi::create([
                    'produksi_id' => $produksi->id,
                    'produk_id' => $produkId,
                    'berat_hasil_kg' => $beratHasil,
                    'jumlah_ekor' => $jumlahEkorProduk,
                ]);

                $stok = StokProduk::firstOrCreate(
                    ['produk_id' => $produkId],
                    ['jumlah_kg' => 0, 'jumlah_ekor' => 0]
                );

                $stok->increment('jumlah_kg', $beratHasil);

                if ($jumlahEkorProduk > 0) {
                    if ($stok->jumlah_ekor === null && (float) $stok->jumlah_kg <= $beratHasil) {
                        $stok->update(['jumlah_ekor' => 0]);
                    }

                    if ($stok->jumlah_ekor !== null) {
                        $stok->increment('jumlah_ekor', $jumlahEkorProduk);
                    }
                }
            }

            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mencatat produksi '.$produksi->kode_produksi,
            ]);
        });

        return redirect()->route('produksi-data.index')
            ->with('success', 'Produksi berhasil dicatat. Stok ayam dan stok produk telah diperbarui.');
    }
}
