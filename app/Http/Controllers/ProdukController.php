<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdukController extends Controller
{
    // =========================
    // MENAMPILKAN DATA PRODUK
    // =========================

    public function index()
    {
        $items = Produk::with('stokProduk')
            ->latest()
            ->paginate(12);

        return view('produk.index', compact('items'));
    }

    // =========================
    // TAMBAH PRODUK
    // KHUSUS ADMIN
    // =========================

    public function create()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        return view('produk.create');
    }

    // =========================
    // SIMPAN PRODUK
    // KHUSUS ADMIN
    // =========================

    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'nama_produk' => 'required|string|max:100',
            'kategori' => 'nullable|string|max:50',
            'satuan' => 'required|string|max:20',
            'harga_jual' => 'required|numeric|min:0',
            'batas_minimum_kg' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
            'stok_kg' => 'required|numeric|min:0',
            'stok_ekor' => 'nullable|integer|min:0',
        ]);

        $wholeChicken = mb_strtolower(trim($data['nama_produk'])) === 'ayam utuh'
            || mb_strtolower(trim($data['kategori'] ?? '')) === 'utuh';

        $produk = DB::transaction(function () use ($data, $wholeChicken) {
            $produk = Produk::create([
                'nama_produk' => $data['nama_produk'],
                'kategori' => $data['kategori'] ?? null,
                'satuan' => $data['satuan'],
                'harga_jual' => $data['harga_jual'],
                'batas_minimum_kg' => $data['batas_minimum_kg'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $stokEkor = $wholeChicken ? ($data['stok_ekor'] ?? null) : null;
            if ((float) $data['stok_kg'] > 0 || ($stokEkor !== null && $stokEkor > 0)) {
                StokProduk::create([
                    'produk_id' => $produk->id,
                    'jumlah_kg' => $data['stok_kg'],
                    'jumlah_ekor' => $stokEkor,
                ]);
            }

            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Menambahkan produk '.$produk->nama_produk,
            ]);

            return $produk;
        });

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil ditambahkan.');
    }

    // =========================
    // EDIT PRODUK
    // KHUSUS ADMIN
    // =========================

    public function edit(Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $stok = $item->stokProduk()->first();
        $wholeChicken = mb_strtolower(trim($item->nama_produk)) === 'ayam utuh'
            || mb_strtolower(trim($item->kategori ?? '')) === 'utuh';

        return view('produk.edit', compact('item', 'stok', 'wholeChicken'));
    }

    // =========================
    // UPDATE PRODUK
    // KHUSUS ADMIN
    // =========================

    public function update(Request $request, Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'nama_produk' => 'required|string|max:100',
            'kategori' => 'nullable|string|max:50',
            'satuan' => 'required|string|max:20',
            'harga_jual' => 'required|numeric|min:0',
            'batas_minimum_kg' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
            'stok_kg' => 'required|numeric|min:0',
            'stok_ekor' => 'nullable|integer|min:0',
        ]);

        $wholeChicken = mb_strtolower(trim($data['nama_produk'])) === 'ayam utuh'
            || mb_strtolower(trim($data['kategori'] ?? '')) === 'utuh';

        DB::transaction(function () use ($data, $item, $wholeChicken) {
            $item->update([
                'nama_produk' => $data['nama_produk'],
                'kategori' => $data['kategori'] ?? null,
                'satuan' => $data['satuan'],
                'harga_jual' => $data['harga_jual'],
                'batas_minimum_kg' => $data['batas_minimum_kg'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $stok = StokProduk::where('produk_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($stok) {
                $stok->update([
                    'jumlah_kg' => $data['stok_kg'],
                    'jumlah_ekor' => $wholeChicken
                        ? ($data['stok_ekor'] ?? null)
                        : null,
                ]);
            } else {
                StokProduk::create([
                    'produk_id' => $item->id,
                    'jumlah_kg' => $data['stok_kg'],
                    'jumlah_ekor' => $wholeChicken ? ($data['stok_ekor'] ?? null) : null,
                ]);
            }

            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mengubah produk dan stok '.$item->nama_produk,
            ]);
        });

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    // =========================
    // HAPUS PRODUK
    // KHUSUS ADMIN
    // =========================

    public function destroy(Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        if (
            $item->detailPenjualan()->exists() ||
            $item->stokProduk()->exists() ||
            $item->hasilProduksi()->exists() ||
            $item->kondisiProduk()->exists()
        ) {
            return back()->with(
                'error',
                'Produk tidak dapat dihapus karena sudah memiliki riwayat stok, produksi, atau transaksi.'
            );
        }

        $namaProduk = $item->nama_produk;

        $item->delete();

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menghapus produk '.$namaProduk,
        ]);

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil dihapus.');
    }
}
