 
@extends('layouts.app')

@section('title', 'Laporan Barang Rusak')

@section('content')

<style>
    .kondisi-container {
        max-width: 1500px;
        margin: 0 auto;
    }

    .kondisi-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .kondisi-header h2 {
        margin: 0;
        color: #263B31;
        font-size: 25px;
        font-weight: 700;
    }

    .kondisi-header p {
        margin: 6px 0 0;
        color: #66776D;
        font-size: 14px;
    }

    .btn-tambah {
        background: #28664F;
        color: white;
        padding: 11px 18px;
        border-radius: 9px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: .2s;
    }

    .btn-tambah:hover {
        background: #1F503E;
        color: white;
    }

    .kondisi-card {
        background: white;
        border-radius: 14px;
        padding: 22px;
        margin-bottom: 25px;
        box-shadow: 0 3px 12px rgba(38, 59, 49, .06);
    }

    .kondisi-card h3 {
        color: #263B31;
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 18px;
    }

    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .kondisi-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 850px;
    }

    .kondisi-table th {
        background: #EAF3ED;
        color: #28664F;
        font-size: 13px;
        font-weight: 700;
        padding: 14px;
        text-align: left;
        white-space: nowrap;
    }

    .kondisi-table td {
        padding: 14px;
        border-bottom: 1px solid #EDF1EE;
        color: #43564B;
        font-size: 13px;
        vertical-align: middle;
    }

    .kondisi-table tbody tr:hover {
        background: #FAFCFA;
    }

    .status {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-menunggu {
        background: #FFF3D6;
        color: #946200;
    }

    .status-diolah {
        background: #E1F2E8;
        color: #28664F;
    }

    .status-lama {
        background: #EEF0F1;
        color: #667078;
    }

    .empty-data {
        text-align: center;
        padding: 30px !important;
        color: #89968E !important;
    }

    .alert-success {
        background: #E1F2E8;
        color: #28664F;
        padding: 13px 16px;
        border-radius: 9px;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .alert-error {
        background: #FCE8E8;
        color: #A83232;
        padding: 13px 16px;
        border-radius: 9px;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .pagination-wrapper {
        margin-top: 18px;
    }

    @media (max-width: 700px) {
        .kondisi-card {
            padding: 16px;
        }
    }
</style>

<div class="kondisi-container">

    <div class="kondisi-header">
        <div>
            <h2>Laporan Barang Rusak</h2>
            <p>Catat dan pantau produk yang rusak agar stok dapat dikendalikan.</p>
        </div>

        <a href="{{ route('kondisi-produk.create') }}" class="btn-tambah">
            + Catat Produk Rusak
        </a>
    </div>

    @if(session('success'))
        <div class="alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            <strong>Terjadi kesalahan:</strong>
            <ul style="margin: 6px 0 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TABEL KONDISI PRODUK --}}
    <div class="kondisi-card">
        <h3>Riwayat Barang Rusak</h3>

        <div class="table-wrapper">
            <table class="kondisi-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Produk</th>
                        <th>Berat (kg)</th>
                        <th>Kondisi</th>
                        <th>Alasan</th>
                        <th>Status Penanganan</th>
                        <th>Tanggal Dicatat</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($items as $i)
                        <tr>
                            <td>{{ $items->firstItem() + $loop->index }}</td>

                            <td>
                                <strong>
                                    {{ $i->hasilProduksi->produk->nama_produk ?? '-' }}
                                </strong>
                            </td>

                            <td>{{ number_format($i->berat_produk_kg, 2, ',', '.') }}</td>

                            <td>
                                {{ ucfirst($i->kondisi ?? '-') }}
                            </td>

                            <td>{{ $i->alasan ?? '-' }}</td>

                            <td>
                                @if($i->status_penanganan === 'menunggu')
                                    <span class="status status-menunggu">
                                        Menunggu Penanganan
                                    </span>
                                @elseif($i->status_penanganan === 'diolah_ulang')
                                    <span class="status status-diolah">
                                        Sudah Diolah Ulang
                                    </span>
                                @else
                                    <span class="status status-lama">
                                        {{ ucfirst(str_replace('_', ' ', $i->status_penanganan ?? '-')) }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $i->tanggal_catat
                                    ? \Carbon\Carbon::parse($i->tanggal_catat)->format('d/m/Y')
                                    : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada data kondisi produk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper">
            {{ $items->links() }}
        </div>
    </div>

</div>

@endsection