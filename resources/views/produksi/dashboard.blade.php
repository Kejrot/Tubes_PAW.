@extends('layouts.app')

@section('title', 'Dashboard Produksi')

@section('content')
<style>
    .production-dashboard { max-width:1500px; }
    .production-heading { margin-bottom:22px; }
    .production-heading h1 { margin:0 0 6px; color:#28664F; font-size:27px; }
    .production-heading p { margin:0; color:#66776D; }
    .production-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
    .production-card,.production-section {
        background:#fff;
        border:1px solid #E5ECE7;
        border-radius:13px;
        padding:19px;
        box-shadow:0 3px 12px rgba(38,59,49,.04);
    }
    .production-card span { display:block; color:#66776D; font-size:13px; }
    .production-card strong { display:block; margin-top:8px; color:#28664F; font-size:24px; }
    .production-card small { display:block; margin-top:5px; color:#89978E; }
    .production-section { margin-top:22px; }
    .production-section h2 { margin:0 0 15px; font-size:18px; }
    .production-columns { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .production-columns .production-section { margin-top:22px; }
    @media(max-width:1000px) { .production-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:650px) {
        .production-grid,.production-columns { grid-template-columns:1fr; }
        .production-card,.production-section { padding:16px; }
    }
</style>

<div class="production-dashboard">
    <div class="production-heading">
        <h1>Dashboard Produksi</h1>
        <p>Pantau stok ayam, penerimaan, hasil produksi, dan laporan barang rusak.</p>
    </div>

    <div class="production-grid">
        <div class="production-card">
            <span>Ayam Hidup Tersedia</span>
            <strong>{{ number_format($totalEkor ?? 0, 0, ',', '.') }} ekor</strong>
            <small>{{ number_format($totalAyamKg ?? 0, 2, ',', '.') }} kg · rata-rata
                {{ number_format(($totalEkor ?? 0) > 0 ? $totalAyamKg / $totalEkor : 0, 3, ',', '.') }} kg/ekor</small>
        </div>
        <div class="production-card">
            <span>Seluruh Bahan Baku</span>
            <strong>{{ number_format($totalBahanBaku ?? 0, 2, ',', '.') }} kg</strong>
            <small>Termasuk ayam hidup dan bahan pendukung</small>
        </div>
        <div class="production-card">
            <span>Produksi Hari Ini</span>
            <strong>{{ number_format($produksiHariIni ?? 0) }} kali</strong>
            <small>{{ now()->format('d/m/Y') }}</small>
        </div>
        <div class="production-card">
            <span>Produksi Bulan Ini</span>
            <strong>{{ number_format($produksiBulanIni ?? 0) }} kali</strong>
            <small>{{ number_format($beratProduksiBulanIni ?? 0, 2, ',', '.') }} kg hasil produksi</small>
        </div>
        <div class="production-card">
            <span>Penerimaan Bulan Ini</span>
            <strong>{{ number_format($penerimaanBulanIni ?? 0) }} kali</strong>
            <small>{{ number_format($ayamDiterimaBulanIni ?? 0) }} ekor diterima</small>
        </div>
        <div class="production-card">
            <span>Ayam Digunakan Bulan Ini</span>
            <strong>{{ number_format($ayamDipakaiBulanIni ?? 0) }} ekor</strong>
            <small>{{ number_format($beratAyamDipakaiBulanIni ?? 0, 2, ',', '.') }} kg bahan baku</small>
        </div>
        <div class="production-card">
            <span>Ayam Mati Bulan Ini</span>
            <strong>{{ number_format($ayamMatiBulanIni ?? 0) }} ekor</strong>
            <small>Dicatat saat penerimaan</small>
        </div>
        <div class="production-card">
            <span>Barang Rusak Menunggu</span>
            <strong>{{ number_format($totalProdukBermasalah ?? 0) }}</strong>
            <small>{{ number_format($totalBarangRusak ?? 0) }} laporan tercatat</small>
        </div>
    </div>

    <div class="production-columns">
        <section class="production-section">
            <h2>Produksi Terbaru</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Tanggal / Kode</th><th>Ayam Digunakan</th><th>Hasil</th><th>Yield</th></tr>
                    </thead>
                    <tbody>
                        @forelse($produksiTerbaru as $produksi)
                            @php($pemakaian = $produksi->pemakaianBahanBaku->first())
                            <tr>
                                <td>{{ $produksi->tanggal }}<br><span class="muted">{{ $produksi->kode_produksi }}</span></td>
                                <td>{{ number_format($pemakaian->jumlah_ekor ?? 0) }} ekor<br>{{ number_format($produksi->total_bahan_kg, 2, ',', '.') }} kg</td>
                                <td>{{ number_format($produksi->total_hasil_kg, 2, ',', '.') }} kg</td>
                                <td>{{ number_format($produksi->yield_persen, 2, ',', '.') }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Belum ada pencatatan produksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="production-section">
            <h2>Stok Produk Jadi</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Produk</th><th>Berat</th><th>Jumlah Ayam Utuh</th></tr></thead>
                    <tbody>
                        @forelse($stokProdukRingkas as $stok)
                            <tr>
                                <td>{{ $stok->produk->nama_produk ?? '-' }}</td>
                                <td>{{ number_format($stok->jumlah_kg, 2, ',', '.') }} kg</td>
                                <td>
                                    @if($stok->produk && (mb_strtolower(trim($stok->produk->nama_produk)) === 'ayam utuh' || mb_strtolower(trim($stok->produk->kategori ?? '')) === 'utuh'))
                                        {{ $stok->jumlah_ekor === null ? 'Belum direkap' : number_format($stok->jumlah_ekor) . ' ekor' }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Belum ada stok produk jadi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="production-section">
        <h2>Laporan Barang Rusak Terbaru</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tanggal</th><th>Produk</th><th>Berat</th><th>Alasan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($produkRusakTerbaru as $rusak)
                        <tr>
                            <td>{{ $rusak->tanggal_catat }}</td>
                            <td>{{ $rusak->hasilProduksi->produk->nama_produk ?? '-' }}</td>
                            <td>{{ number_format($rusak->berat_produk_kg, 2, ',', '.') }} kg</td>
                            <td>{{ $rusak->alasan ?: '-' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $rusak->status_penanganan)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada laporan barang rusak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
