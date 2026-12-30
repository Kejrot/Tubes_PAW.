
@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')

<h1>Dashboard Owner</h1>
<p class="muted">Ringkasan penjualan, keuangan, persediaan, dan produksi PoultryStock.</p>

<style>
    .owner-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .owner-card {
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .owner-card .muted {
        font-size: 14px;
    }

    .owner-card h2 {
        margin: 12px 0 0;
        font-size: 24px;
    }

    .warning-section {
        margin-top: 24px;
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .owner-section {
        margin-top: 24px;
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .owner-section h2 {
        margin-top: 0;
        font-size: 20px;
    }

    .sales-filter {
        display: flex;
        align-items: end;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .sales-filter label {
        margin-top: 0;
    }

    .sales-filter input,
    .sales-filter select {
        min-width: 180px;
    }

    .sales-chart {
        display: block;
        width: 100%;
        height: 300px;
    }

    .owner-section table {
        margin-top: 12px;
    }

    .warning-section h2 {
        margin-top: 0;
        font-size: 20px;
    }

    .warning-item {
        padding: 13px 15px;
        margin-top: 10px;
        border: 1px solid #f1d6a5;
        background: #fff9ed;
        border-radius: 8px;
    }

    .warning-item strong {
        display: block;
        margin-bottom: 5px;
    }

    .warning-empty {
        padding: 15px;
        background: #f0f8f3;
        border-radius: 8px;
        color: #246b48;
    }

    @media(max-width: 900px) {
        .owner-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media(max-width: 550px) {
        .owner-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="owner-grid">

    <div class="owner-card">
        <div class="muted">Penjualan ({{ $labelPeriodePenjualan }})</div>
        <h2>Rp {{ number_format($totalPenjualanBulanIni ?? 0, 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Pengeluaran Operasional ({{ $labelPeriodePenjualan }})</div>
        <h2>Rp {{ number_format($totalPengeluaranBulanIni ?? 0, 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Selisih Penjualan dan Pengeluaran</div>
        <h2>Rp {{ number_format(($totalPenjualanBulanIni ?? 0) - ($totalPengeluaranBulanIni ?? 0), 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Stok Bahan Baku</div>
        <h2>{{ number_format($totalBahanBaku ?? 0, 2, ',', '.') }} kg</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Ayam Hidup</div>
        <h2>{{ number_format($totalEkor ?? 0) }} ekor</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Stok Produk Jadi</div>
        <h2>{{ number_format($totalProdukJadi ?? 0, 2, ',', '.') }} kg</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Produksi Tercatat</div>
        <h2>{{ number_format($totalProduksi ?? 0) }} kali</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Produk Bermasalah</div>
        <h2>{{ number_format($totalProdukBermasalah ?? 0) }}</h2>
    </div>

</div>

<section class="owner-section">
    <h2>Tren Penjualan</h2>
    <form method="GET" action="{{ route('dashboard') }}" class="sales-filter" id="sales-filter">
        <div>
            <label for="periode">Tampilkan berdasarkan</label>
            <select name="periode" id="periode">
                <option value="bulan" @selected($periode === 'bulan')>Bulan</option>
                <option value="hari" @selected($periode === 'hari')>Hari</option>
            </select>
        </div>
        <div id="month-filter">
            <label for="bulan">Bulan</label>
            <input type="month" name="bulan" id="bulan" value="{{ $bulanTerpilih }}">
        </div>
        <div id="day-filter">
            <label for="tanggal">Tanggal</label>
            <input type="date" name="tanggal" id="tanggal" value="{{ $tanggalTerpilih }}">
        </div>
        <button type="submit">Terapkan Filter</button>
    </form>
    <p class="muted">
        @if($periode === 'hari')
            Grafik menunjukkan penjualan per jam pada tanggal terpilih.
        @else
            Grafik menunjukkan penjualan per hari pada bulan terpilih.
        @endif
    </p>
    <canvas id="sales-chart" class="sales-chart" role="img"
            aria-label="Grafik tren penjualan {{ $labelPeriodePenjualan }}"></canvas>
</section>

<section class="owner-section">
    <h2>Produk Terlaris</h2>
    <p class="muted">Berdasarkan total berat terjual pada periode {{ $labelPeriodePenjualan }}.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Berat Terjual</th>
                    <th>Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($produkTerlaris as $produk)
                    <tr>
                        <td>{{ $produk->nama_produk }}</td>
                        <td>{{ number_format($produk->total_kg, 2, ',', '.') }} kg</td>
                        <td>Rp {{ number_format($produk->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">Belum ada data penjualan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- PERINGATAN STOK MENIPIS --}}
<div class="warning-section">

    <h2>Peringatan Stok Menipis</h2>
    <p class="muted">Daftar bahan baku dan produk yang stoknya sudah mencapai atau berada di bawah batas minimum.</p>

    @if(($stokAyamMenipis ?? collect())->isEmpty() && ($stokProdukMenipis ?? collect())->isEmpty())

        <div class="warning-empty">
            Semua stok yang dipantau masih berada di atas batas minimum.
        </div>

    @else

        @foreach($stokAyamMenipis ?? [] as $item)
            <div class="warning-item">
                <strong>Ayam Hidup - {{ $item->nama_bahan }}</strong>
                Stok saat ini: {{ number_format($item->stok_ekor) }} ekor
                <br>
                Batas minimum: {{ number_format($item->batas_minimum_ekor) }} ekor
            </div>
        @endforeach

        @foreach($stokProdukMenipis ?? [] as $item)
            <div class="warning-item">
                <strong>Produk: {{ $item->nama_produk }}</strong>
                Stok saat ini: {{ number_format($item->stok_normal_kg ?? 0, 2, ',', '.') }} kg
                <br>
                Batas minimum: {{ number_format($item->batas_minimum_kg, 2, ',', '.') }} kg
            </div>
        @endforeach

    @endif

</div>

<script>
    const salesPeriodSelect = document.getElementById('periode');
    const monthFilter = document.getElementById('month-filter');
    const dayFilter = document.getElementById('day-filter');

    function updateSalesFilter() {
        const showMonth = salesPeriodSelect.value === 'bulan';
        monthFilter.hidden = !showMonth;
        dayFilter.hidden = showMonth;
    }

    salesPeriodSelect.addEventListener('change', updateSalesFilter);
    updateSalesFilter();

    const chart = document.getElementById('sales-chart');
    const chartLabels = @json($chartLabels);
    const chartValues = @json($chartValues);
    const hourlyChart = @json($periode === 'hari');

    function drawSalesChart() {
        const ratio = window.devicePixelRatio || 1;
        const width = chart.clientWidth;
        const height = chart.clientHeight;
        const context = chart.getContext('2d');
        chart.width = width * ratio;
        chart.height = height * ratio;
        context.scale(ratio, ratio);
        context.clearRect(0, 0, width, height);

        const padding = { top: 18, right: 18, bottom: 38, left: 70 };
        const plotWidth = width - padding.left - padding.right;
        const plotHeight = height - padding.top - padding.bottom;
        const maxValue = Math.max(...chartValues, 1);
        const steps = 4;

        context.font = '12px Inter, Arial, sans-serif';
        context.textAlign = 'right';
        context.textBaseline = 'middle';
        context.strokeStyle = '#e5e9ee';
        context.fillStyle = '#66776d';

        for (let step = 0; step <= steps; step++) {
            const y = padding.top + (plotHeight * step / steps);
            const amount = maxValue * (steps - step) / steps;
            context.beginPath();
            context.moveTo(padding.left, y);
            context.lineTo(width - padding.right, y);
            context.stroke();
            context.fillText('Rp ' + Math.round(amount).toLocaleString('id-ID'), padding.left - 9, y);
        }

        const points = chartValues.map((value, index) => ({
            x: padding.left + (chartValues.length === 1 ? plotWidth / 2 : plotWidth * index / (chartValues.length - 1)),
            y: padding.top + plotHeight - (value / maxValue) * plotHeight
        }));

        if (points.length) {
            context.beginPath();
            points.forEach((point, index) => {
                if (index === 0) context.moveTo(point.x, point.y);
                else context.lineTo(point.x, point.y);
            });
            context.strokeStyle = '#28664f';
            context.lineWidth = 3;
            context.stroke();
            points.forEach(point => {
                context.beginPath();
                context.arc(point.x, point.y, 3, 0, Math.PI * 2);
                context.fillStyle = '#28664f';
                context.fill();
            });
        }

        const labelStep = Math.max(1, Math.ceil(chartLabels.length / 12));
        context.textAlign = 'center';
        context.textBaseline = 'top';
        context.fillStyle = '#66776d';
        chartLabels.forEach((label, index) => {
            if (index % labelStep === 0 || index === chartLabels.length - 1) {
                const x = padding.left + (chartLabels.length === 1 ? plotWidth / 2 : plotWidth * index / (chartLabels.length - 1));
                const text = String('00' + label).slice(-2) + (hourlyChart ? ':00' : '');
                context.fillText(text, x, height - padding.bottom + 12);
            }
        });
    }

    drawSalesChart();
    window.addEventListener('resize', drawSalesChart);
</script>

@endsection
