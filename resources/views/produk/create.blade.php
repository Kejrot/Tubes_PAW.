
@extends('layouts.app')
@section('title','Create Produk')

@section('content')
<h1>Create Produk</h1>

<div class="card">
    <form method="POST" action="{{ route('produk.store') }}">
        @csrf

        <label>Nama Produk</label>
        <input name="nama_produk" value="{{ old('nama_produk') }}" required>

        <label>Kategori</label>
        <input name="kategori" value="{{ old('kategori') }}">

        <label>Satuan</label>
        <input name="satuan" value="{{ old('satuan', 'kg') }}" required>

        <label>Harga Jual Default (Rp/Kg)</label>
        <input type="number" name="harga_jual"
            value="{{ old('harga_jual', 0) }}"
            min="0" step="0.01" required>
        <small class="muted">Khusus ayam utuh, harga ditentukan per ekor saat transaksi.</small>

        <label>Batas Minimum Stok (Kg)</label>
        <input type="number" name="batas_minimum_kg"
            value="{{ old('batas_minimum_kg', 0) }}"
            min="0" step="0.01" required>

        <label>Stok Awal (Kg)</label>
        <input type="number" name="stok_kg"
            value="{{ old('stok_kg', 0) }}"
            min="0" step="0.01" required>

        <div id="stok-ekor-field" hidden>
            <label>Jumlah Ayam Utuh (Ekor)</label>
            <input type="number" name="stok_ekor" id="stok_ekor"
                value="{{ old('stok_ekor') }}"
                min="0" step="1" disabled>
        </div>

        <label>Keterangan</label>
        <textarea name="keterangan">{{ old('keterangan') }}</textarea>

        <div class="actions" style="margin-top:18px">
            <button type="submit">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('produk.index') }}">Kembali</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const namaProduk = document.querySelector('[name="nama_produk"]');
    const kategori = document.querySelector('[name="kategori"]');
    const stokEkorField = document.getElementById('stok-ekor-field');
    const stokEkor = document.getElementById('stok_ekor');

    function updateWholeChickenFields() {
        const isWholeChicken = namaProduk.value.trim().toLocaleLowerCase() === 'ayam utuh'
            || kategori.value.trim().toLocaleLowerCase() === 'utuh';

        stokEkorField.hidden = !isWholeChicken;
        stokEkor.disabled = !isWholeChicken;
    }

    namaProduk.addEventListener('input', updateWholeChickenFields);
    kategori.addEventListener('input', updateWholeChickenFields);
    updateWholeChickenFields();
});
</script>
@endsection
