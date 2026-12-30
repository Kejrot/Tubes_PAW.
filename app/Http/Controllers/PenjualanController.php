<?php

namespace App\Http\Controllers;

use App\Models\DetailPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenjualanController extends Controller
{
    public function index()
    {
        $items = Penjualan::with([
            'pelanggan',
            'user',
            'detailPenjualan.produk',
        ])
            ->latest('tanggal')
            ->latest('id')
            ->paginate(15);

        return view('penjualan.index', compact('items'));
    }

    public function create()
    {
        $pelanggan = Pelanggan::where('is_active', true)
            ->orderBy('nama_perusahaan')
            ->get();

        $produk = Produk::orderBy('nama_produk')
            ->get()
            ->reject(fn (Produk $produk) => $this->isWholeChicken($produk));

        $stok = StokProduk::whereIn('produk_id', $produk->pluck('id'))
            ->get()
            ->keyBy('produk_id');

        return view('penjualan.create', compact('pelanggan', 'produk', 'stok'));
    }

    public function createWholeChicken()
    {
        $produk = $this->findWholeChickenProduct();
        abort_if(! $produk, 404, 'Data produk ayam utuh belum tersedia.');

        $stok = StokProduk::where('produk_id', $produk->id)->first();

        $pelanggan = Pelanggan::where('is_active', true)
            ->orderBy('nama_perusahaan')
            ->get();

        return view('penjualan.ayam-utuh', compact('pelanggan', 'produk', 'stok'));
    }

    public function store(Request $request)
    {
        return $this->storeTransaction($request, false);
    }

    public function storeWholeChicken(Request $request)
    {
        return $this->storeTransaction($request, true);
    }

    public function receipt(Penjualan $penjualan)
    {
        $penjualan->load([
            'pelanggan',
            'user',
            'detailPenjualan.produk',
        ]);

        return view('penjualan.struk', compact('penjualan'));
    }

    private function storeTransaction(Request $request, bool $wholeChickenOnly)
    {
        $data = $request->validate([
            'pelanggan_id' => 'nullable|exists:pelanggan,id',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string',
            'metode_pembayaran' => 'required|in:tunai,transfer,qris',
            'jumlah_dibayar' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|exists:produk,id',
            'items.*.jumlah_kg' => 'required|numeric|gt:0',
            'items.*.jumlah_ekor' => 'nullable|integer|min:0',
            'items.*.harga_per_ekor' => 'nullable|numeric|gt:0',
        ]);

        $lines = [];
        $requiredStocks = [];
        $totalHarga = 0;

        foreach ($data['items'] as $item) {
            $produk = Produk::findOrFail($item['produk_id']);
            $isWholeChicken = $this->isWholeChicken($produk);

            if ($isWholeChicken !== $wholeChickenOnly) {
                throw ValidationException::withMessages([
                    'items' => [$wholeChickenOnly
                        ? 'Halaman ini hanya untuk transaksi ayam utuh.'
                        : 'Ayam utuh harus dicatat melalui halaman transaksi ayam utuh.'],
                ]);
            }

            $berat = round((float) $item['jumlah_kg'], 2);
            $jumlahEkor = (int) ($item['jumlah_ekor'] ?? 0);

            if ($isWholeChicken) {
                if ($jumlahEkor !== 1) {
                    throw ValidationException::withMessages([
                        'items' => ['Setiap baris ayam utuh harus mewakili satu ekor.'],
                    ]);
                }

                $hargaPerEkor = round((float) ($item['harga_per_ekor'] ?? 0), 2);
                if ($hargaPerEkor <= 0) {
                    throw ValidationException::withMessages([
                        'items' => ['Harga setiap ekor ayam utuh wajib diisi.'],
                    ]);
                }

                $hargaPerKg = round($hargaPerEkor / $berat, 2);
                $subtotal = $hargaPerEkor;
            } else {
                $hargaPerEkor = null;
                $jumlahEkor = 0;
                $hargaPerKg = round((float) ($produk->harga_jual ?? 0), 2);
                $subtotal = round($berat * $hargaPerKg, 2);
            }

            $totalHarga += $subtotal;
            $requiredStocks[$produk->id]['berat'] =
                ($requiredStocks[$produk->id]['berat'] ?? 0) + $berat;
            $requiredStocks[$produk->id]['ekor'] =
                ($requiredStocks[$produk->id]['ekor'] ?? 0) + $jumlahEkor;

            $lines[] = [
                'produk_id' => $produk->id,
                'jumlah_kg' => $berat,
                'jumlah_ekor' => $jumlahEkor,
                'harga_per_kg' => $hargaPerKg,
                'harga_per_ekor' => $hargaPerEkor,
                'subtotal' => $subtotal,
            ];
        }

        $totalHarga = round($totalHarga, 2);
        $jumlahDibayar = round((float) $data['jumlah_dibayar'], 2);
        $metodePembayaran = $data['metode_pembayaran'];

        if ($jumlahDibayar < $totalHarga) {
            throw ValidationException::withMessages([
                'jumlah_dibayar' => 'Jumlah pembayaran tidak boleh kurang dari total transaksi.',
            ]);
        }

        if ($metodePembayaran !== 'tunai' && $jumlahDibayar !== $totalHarga) {
            throw ValidationException::withMessages([
                'jumlah_dibayar' => 'Pembayaran transfer atau QRIS harus sama dengan total transaksi.',
            ]);
        }

        $penjualan = DB::transaction(function () use (
            $data,
            $lines,
            $requiredStocks,
            $totalHarga,
            $jumlahDibayar,
            $metodePembayaran
        ) {
            $stocks = [];
            foreach ($requiredStocks as $produkId => $required) {
                $stok = StokProduk::where('produk_id', $produkId)
                    ->lockForUpdate()
                    ->first();

                if (! $stok || (float) $stok->jumlah_kg < $required['berat']) {
                    $produk = Produk::find($produkId);
                    throw ValidationException::withMessages([
                        'items' => ['Stok '.($produk->nama_produk ?? 'produk').' tidak mencukupi.'],
                    ]);
                }

                if (
                    $required['ekor'] > 0 &&
                    $stok->jumlah_ekor !== null &&
                    $stok->jumlah_ekor < $required['ekor']
                ) {
                    throw ValidationException::withMessages([
                        'items' => ['Stok ayam utuh dalam satuan ekor tidak mencukupi.'],
                    ]);
                }

                $stocks[$produkId] = $stok;
            }

            $penjualan = Penjualan::create([
                'kode_penjualan' => 'TRX-'.now()->format('YmdHis')
                    .'-'.strtoupper(Str::random(4)),
                'pelanggan_id' => $data['pelanggan_id'] ?? null,
                'user_id' => auth()->id(),
                'tanggal' => $data['tanggal'],
                'total_harga' => $totalHarga,
                'jumlah_dibayar' => $jumlahDibayar,
                'metode_pembayaran' => $metodePembayaran,
                'kembalian' => $metodePembayaran === 'tunai'
                    ? round($jumlahDibayar - $totalHarga, 2)
                    : 0,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            foreach ($lines as $line) {
                DetailPenjualan::create([
                    'penjualan_id' => $penjualan->id,
                    ...$line,
                ]);
            }

            foreach ($requiredStocks as $produkId => $required) {
                $stocks[$produkId]->decrement('jumlah_kg', $required['berat']);

                if ($required['ekor'] > 0 && $stocks[$produkId]->jumlah_ekor !== null) {
                    $stocks[$produkId]->decrement('jumlah_ekor', $required['ekor']);
                }
            }

            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mencatat transaksi penjualan dengan kode '
                    .$penjualan->kode_penjualan,
            ]);

            return $penjualan;
        });

        return redirect()
            ->route('penjualan.receipt', $penjualan)
            ->with('success', 'Transaksi berhasil disimpan. Struk siap dicetak.');
    }

    private function findWholeChickenProduct(): ?Produk
    {
        return Produk::orderBy('nama_produk')
            ->get()
            ->first(fn (Produk $produk) => $this->isWholeChicken($produk));
    }

    private function isWholeChicken(Produk $produk): bool
    {
        return mb_strtolower(trim($produk->nama_produk)) === 'ayam utuh'
            || mb_strtolower(trim($produk->kategori ?? '')) === 'utuh';
    }
}
