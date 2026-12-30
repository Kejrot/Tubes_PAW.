@extends('layouts.app')
@section('title','Edit Supplier')
@section('content')
<h1>Edit Supplier</h1>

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

    <form method="POST" action="{{ route('suppliers.update', $item) }}">
        @csrf
        @method('PUT')

        <label>Nama Supplier</label>
        <input name="nama_supplier"
            value="{{ old('nama_supplier', $item->nama_supplier) }}" required>

        <label>Harga Ayam per Kg (Rp)</label>
        <input type="number" name="harga_per_kg"
            value="{{ old('harga_per_kg', $item->harga_per_kg) }}"
            min="0" step="0.01">
        <small class="muted">Harga ini digunakan pada perbandingan harga supplier.</small>

        <label>Alamat</label>
        <textarea name="alamat">{{ old('alamat', $item->alamat) }}</textarea>

        <label>No. Telepon</label>
        <input name="no_telepon" value="{{ old('no_telepon', $item->no_telepon) }}">

        <div class="actions" style="margin-top:18px">
            <button type="submit">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('suppliers.index') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection