
@extends('layouts.app')

@section('title', 'Data Produk')

@section('content')

@php
    $isAdmin = auth()->user()->role === 'admin';
@endphp

<div class="actions" style="justify-content:space-between; align-items:center; margin-bottom:20px;">
    <div>
        <h1>Data Produk</h1>
        <p class="muted">
            Daftar produk, harga jual, dan persediaan PoultryStock.
        </p>
    </div>

    @if($isAdmin)
        <a class="btn" href="{{ route('produk.create') }}">
            + Tambah Produk
        </a>
    @endif
</div>

<div class="card">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Harga Jual</th>
                    <th>Stok Produk</th>
                    <th>Keterangan</th>

                    @if($isAdmin)
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>

            <tbody>
                @forelse($items as $item)

                    @php
                        $totalStok = $item->stokProduk->sum('jumlah_kg');
                        $wholeChicken = mb_strtolower(trim($item->nama_produk)) === 'ayam utuh'
                            || mb_strtolower(trim($item->kategori ?? '')) === 'utuh';
                        $stokAyamUtuh = $item->stokProduk->first();
                    @endphp

                    <tr>
                        <td>
                            <strong>{{ $item->nama_produk }}</strong>
                        </td>

                        <td>
                            {{ $item->kategori ?? '-' }}
                        </td>

                        <td>
                            {{ $item->satuan ?? '-' }}
                        </td>

                        <td>
                            @if($wholeChicken)
                                Ditentukan per ekor saat transaksi
                            @else
                                Rp{{ number_format($item->harga_jual, 0, ',', '.') }}/kg
                            @endif
                        </td>

                        <td>
                            <strong>
                                {{ number_format($totalStok, 2, ',', '.') }} kg
                            </strong>
                            @if($wholeChicken)
                                <br>
                                <small>
                                    @if($stokAyamUtuh && $stokAyamUtuh->jumlah_ekor === null)
                                        Jumlah ekor belum direkap
                                    @else
                                        {{ number_format($stokAyamUtuh->jumlah_ekor ?? 0) }} ekor
                                    @endif
                                </small>
                            @endif
                        </td>

                        <td>
                            {{ $item->keterangan ?? '-' }}
                        </td>

                        @if($isAdmin)
                            <td>
                                <div class="actions">

                                    <a class="btn btn-secondary"
                                       href="{{ route('produk.edit', $item) }}">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('produk.destroy', $item) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button class="btn-danger" type="submit">
                                            Hapus
                                        </button>

                                    </form>

                                </div>
                            </td>
                        @endif

                    </tr>

                @empty
                    <tr>
                        <td colspan="{{ $isAdmin ? 7 : 6 }}"
                            style="text-align:center; padding:30px;">
                            Belum ada data produk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:20px;">
        {{ $items->links() }}
    </div>

</div>

@endsection
