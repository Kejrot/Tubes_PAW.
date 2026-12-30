<?php

namespace App\Http\Controllers;

use App\Models\HasilProduksi;
use App\Models\KondisiProduk;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KondisiProdukController extends Controller
{
    public function index()
    {
        $items = KondisiProduk::with([
            'hasilProduksi.produk',
        ])
            ->latest()
            ->paginate(15);

        return view('kondisi_produk.index', compact('items'));
    }

    public function create()
    {
        $hasil = HasilProduksi::with('produk')->latest()->get();

        return view('kondisi_produk.create', compact('hasil'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'hasil_produksi_id' => 'required|exists:hasil_produksi,id',
            'berat_produk_kg' => 'required|numeric|min:0.01',
            'kondisi' => 'required|in:rusak',
            'alasan' => 'nullable|string',
            'tanggal_catat' => 'required|date',
        ]);

        DB::transaction(function () use ($d) {

            $hasil = HasilProduksi::whereKey($d['hasil_produksi_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Menghitung total produk rusak yang sudah dicatat
            $tercatat = KondisiProduk::where(
                'hasil_produksi_id',
                $hasil->id
            )->sum('berat_produk_kg');

            // Memastikan berat rusak tidak melebihi hasil produksi
            if ($tercatat + $d['berat_produk_kg'] > $hasil->berat_hasil_kg) {
                throw ValidationException::withMessages([
                    'berat_produk_kg' => 'Berat produk rusak melebihi sisa hasil produksi.',
                ]);
            }

            // Mengunci stok produk
            $stok = StokProduk::where('produk_id', $hasil->produk_id)
                ->lockForUpdate()
                ->first();

            if (! $stok || $stok->jumlah_kg < $d['berat_produk_kg']) {
                throw ValidationException::withMessages([
                    'berat_produk_kg' => 'Stok produk tidak mencukupi.',
                ]);
            }

            // Menyimpan data produk rusak
            KondisiProduk::create($d + [
                'user_id' => auth()->id(),
            ]);

            // Mengurangi stok produk
            $stok->decrement('jumlah_kg', $d['berat_produk_kg']);

            // Mencatat aktivitas
            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mencatat produk rusak',
            ]);
        });

        return redirect()
            ->route('kondisi-produk.index')
            ->with('success', 'Produk rusak berhasil dicatat dan stok telah disesuaikan.');
    }
}
