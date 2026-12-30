@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')

<div class="actions" style="justify-content:space-between">
    <h1>Transaksi</h1>

    <div class="actions">
        <a href="{{ route('penjualan.ayam_utuh.create') }}" class="btn btn-secondary">+ Transaksi Ayam Utuh</a>
        <a href="{{ route('penjualan.create') }}" class="btn">+ Buat Transaksi</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="card">
    <h2>Riwayat Transaksi</h2>
    <p class="muted">
        Daftar penjualan, pembayaran, dan struk transaksi.
    </p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Produk Keluar</th>
                    <th>Total Berat</th>
                    <th>Total Harga</th>
                    <th>Dicatat Oleh</th>
                    <th>Struk</th>
                </tr>
            </thead>

            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item->kode_penjualan }}</td>

                        <td>
                            {{ $item->pelanggan->nama_perusahaan ?? 'Umum' }}
                        </td>

                        <td>
                            {{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}
                        </td>

                        <td>
                            @foreach($item->detailPenjualan as $detail)
                                <div style="margin-bottom:5px">
                                    {{ $detail->produk->nama_produk ?? '-' }}
                                    @if($detail->jumlah_ekor > 0)
                                        · {{ $detail->jumlah_ekor }} ekor
                                    @endif
                                    ({{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg)
                                </div>
                            @endforeach
                        </td>

                        <td>
                            {{ number_format($item->detailPenjualan->sum('jumlah_kg'), 2, ',', '.') }}
                            kg
                        </td>

                        <td>
                            Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                        </td>

                        <td>
                            {{ $item->user->nama ?? $item->user->name ?? '-' }}
                        </td>

                        <td><a class="btn btn-secondary" href="{{ route('penjualan.receipt', $item) }}">Lihat / Cetak</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center">
                            Belum ada transaksi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:15px">
        {{ $items->links() }}
    </div>
</div>

@endsection