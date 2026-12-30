@extends('layouts.app')

@section('title', 'Struk ' . $penjualan->kode_penjualan)

@section('content')
<div class="receipt-actions actions">
    <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Kembali ke Transaksi</a>
    <button type="button" onclick="window.print()">Cetak Struk</button>
</div>

<article class="receipt">
    <header>
        <h1>PoultryStock</h1>
        <p>Struk Pembayaran</p>
        <strong>{{ $penjualan->kode_penjualan }}</strong>
        <p>{{ $penjualan->tanggal->format('d/m/Y') }}</p>
    </header>

    <div class="receipt-customer">
        <span>Pelanggan</span>
        <strong>{{ $penjualan->pelanggan->nama_perusahaan ?? 'Pelanggan umum' }}</strong>
    </div>

    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Jumlah / Berat</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($penjualan->detailPenjualan as $detail)
                <tr>
                    <td>{{ $detail->produk->nama_produk ?? '-' }}</td>
                    <td>
                        @if($detail->jumlah_ekor > 0)
                            {{ $detail->jumlah_ekor }} ekor ·
                        @endif
                        {{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg
                    </td>
                    <td>
                        @if($detail->jumlah_ekor > 0)
                            Rp {{ number_format($detail->harga_per_ekor, 0, ',', '.') }}/ekor
                        @else
                            Rp {{ number_format($detail->harga_per_kg, 0, ',', '.') }}/kg
                        @endif
                    </td>
                    <td>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="receipt-totals">
        <div><span>Total</span><strong>Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</strong></div>
        <div><span>Dibayar</span><strong>Rp {{ number_format($penjualan->jumlah_dibayar, 0, ',', '.') }}</strong></div>
        <div><span>Metode</span><strong>{{ strtoupper($penjualan->metode_pembayaran ?? '—') }}</strong></div>
        <div><span>Kembalian</span><strong>Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</strong></div>
    </div>

    @if($penjualan->keterangan)
        <p class="receipt-note"><strong>Catatan:</strong> {{ $penjualan->keterangan }}</p>
    @endif

    <footer>Terima kasih atas pembelian Anda.</footer>
</article>

<style>
    .receipt-actions { justify-content:flex-end; margin-bottom:16px; }
    .receipt {
        max-width:820px;
        margin:0 auto;
        padding:32px;
        background:white;
        border:1px solid #e1eae2;
        border-radius:12px;
    }
    .receipt header { text-align:center; margin-bottom:24px; }
    .receipt header h1 { margin:0; }
    .receipt header p { margin:4px 0; }
    .receipt-customer,.receipt-totals > div {
        display:flex;
        justify-content:space-between;
        gap:12px;
        padding:8px 0;
    }
    .receipt table { margin:12px 0; }
    .receipt-totals { max-width:400px; margin:18px 0 0 auto; }
    .receipt-note { border-top:1px solid #e5e9ee; padding-top:14px; }
    .receipt footer { text-align:center; margin-top:30px; color:#66776d; }
    @media print {
        body { background:#fff; }
        header.topbar,.sidebar,.receipt-actions { display:none !important; }
        .content { padding:0 !important; background:#fff !important; }
        .receipt { max-width:none; border:0; border-radius:0; padding:0; }
        .receipt table { min-width:0; }
    }
</style>
@endsection
