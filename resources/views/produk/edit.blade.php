
@extends('layouts.app')
@section('title','Edit Produk')

@section('content')
<h1>Edit Produk</h1>

<div class="card">
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul style="margin:8px 0 0 20px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('produk.update',$item) }}">
        @csrf
        @method('PUT')

        <label>Nama Produk</label>
        <input name="nama_produk"
            value="{{ old('nama_produk', $item->nama_produk) }}" required>

        <label>Kategori</label>
        <input name="kategori"
            value="{{ old('kategori', $item->kategori) }}">

        <label>Satuan</label>
        <input name="satuan"
            value="{{ old('satuan', $item->satuan) }}" required>

        <label>Harga Jual Default (Rp/Kg)</label>
        <input type="number" name="harga_jual"
            value="{{ old('harga_jual', $item->harga_jual) }}"
            min="0" step="0.01" required>
        <small class="muted">Khusus ayam utuh, harga ditentukan per ekor saat transaksi.</small>

        <label>Batas Minimum Stok (Kg)</label>
        <input type="number" name="batas_minimum_kg"
            value="{{ old('batas_minimum_kg', $item->batas_minimum_kg) }}"
            min="0" step="0.01" required>

        <label>Stok Produk (Kg)</label>
        <input type="number" name="stok_kg"
            value="{{ old('stok_kg', $stok->jumlah_kg ?? 0) }}"
            min="0" step="0.01" required>

        @if($wholeChicken)
            <label>Jumlah Ayam Utuh (Ekor)</label>
            <input type="number" name="stok_ekor"
                value="{{ old('stok_ekor', $stok?->jumlah_ekor) }}"
                min="0" step="1">
            <small class="muted">
                Kosongkan jika jumlah ekor belum direkap; isi 0 jika stok memang tidak ada.
            </small>
        @endif

        <label>Keterangan</label>
        <textarea name="keterangan">{{ old('keterangan', $item->keterangan) }}</textarea>

        <div class="actions" style="margin-top:18px">
            <button type="submit">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('produk.index') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection
