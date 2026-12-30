
@extends('layouts.app')

@section('title', 'Data Produksi')

@section('content')

<div class="actions" style="justify-content:space-between">
    <h1>Data Produksi</h1>
    <a class="btn" href="{{ route('produksi-data.create') }}">
        + Tambah Produksi
    </a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Produksi</th>
                    <th>Tanggal</th>
                    <th>Target (kg)</th>
                    <th>Ayam Digunakan</th>
                    <th>Produk</th>
                    <th>Hasil (kg)</th>
                    <th>Yield</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody>
                @forelse($items as $i)
                    <tr>
                        <td>{{ $i->kode_produksi }}</td>
                        <td>{{ $i->tanggal }}</td>
                        <td>{{ number_format($i->target_produksi_kg, 2, ',', '.') }}</td>
                        <td>
                            {{ number_format($i->pemakaianBahanBaku->sum('jumlah_ekor')) }} ekor
                            <br>{{ number_format($i->total_bahan_kg, 2, ',', '.') }} kg
                        </td>

                        <td>
                            @foreach($i->hasilProduksi as $hasil)
                                <div style="margin-bottom:5px">
                                    {{ $hasil->produk->nama_produk ?? '-' }}
                                    @if($hasil->jumlah_ekor > 0)
                                        · {{ number_format($hasil->jumlah_ekor) }} ekor
                                    @endif
                                </div>
                            @endforeach
                        </td>

                        <td>{{ number_format($i->total_hasil_kg, 2, ',', '.') }}</td>

                        <td>{{ number_format($i->yield_persen, 2, ',', '.') }}%</td>
                        <td>{{ $i->keterangan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center">
                            Belum ada data produksi.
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
