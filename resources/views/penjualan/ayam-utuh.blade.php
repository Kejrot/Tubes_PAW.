@extends('layouts.app')

@section('title', 'Transaksi Ayam Utuh')

@section('content')
<div class="actions" style="justify-content:space-between; margin-bottom:20px">
    <div>
        <h1>Transaksi Ayam Utuh</h1>
        <p class="muted">Setiap baris mencatat satu ekor dengan berat dan harga jual per ekor.</p>
    </div>
    <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<form method="POST" action="{{ route('penjualan.ayam_utuh.store') }}" id="whole-chicken-form">
    @csrf
    <div class="card">
        <h2>Informasi Transaksi</h2>
        <div class="form-grid">
            <div>
                <label for="pelanggan_id">Pelanggan</label>
                <select name="pelanggan_id" id="pelanggan_id">
                    <option value="">Pelanggan umum / tanpa pelanggan</option>
                    @foreach($pelanggan as $item)
                        <option value="{{ $item->id }}" @selected(old('pelanggan_id') == $item->id)>
                            {{ $item->nama_perusahaan }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal">Tanggal Transaksi</label>
                <input type="date" name="tanggal" id="tanggal"
                       value="{{ old('tanggal', date('Y-m-d')) }}" required>
            </div>
        </div>
        <label for="keterangan">Keterangan</label>
        <textarea name="keterangan" id="keterangan">{{ old('keterangan') }}</textarea>
    </div>

    <div class="card">
        <h2>{{ $produk->nama_produk }}</h2>
        <p class="muted">
            Berat produk yang tersedia: {{ number_format($stok->jumlah_kg ?? 0, 2, ',', '.') }} kg.
            @if($stok?->jumlah_ekor === null)
                Jumlah ekor untuk stok lama belum direkap; validasi dilakukan berdasarkan berat tersedia.
            @else
                {{ number_format($stok->jumlah_ekor) }} ekor tersedia.
            @endif
            Masukkan berat dan harga aktual untuk setiap ekor.
        </p>

        <div id="bird-rows">
            @php($oldItems = old('items', [['jumlah_kg' => '', 'harga_per_ekor' => '']]))
            @foreach($oldItems as $index => $oldItem)
                <div class="bird-row">
                    <strong class="bird-number">Ekor {{ $loop->iteration }}</strong>
                    <input type="hidden" name="items[{{ $index }}][produk_id]" value="{{ $produk->id }}">
                    <input type="hidden" name="items[{{ $index }}][jumlah_ekor]" value="1">
                    <div>
                        <label>Berat (kg)</label>
                        <input type="number" name="items[{{ $index }}][jumlah_kg]"
                               class="bird-weight" min="0.01" step="0.01"
                               value="{{ $oldItem['jumlah_kg'] ?? '' }}" required>
                    </div>
                    <div>
                        <label>Harga per ekor (Rp)</label>
                        <input type="number" name="items[{{ $index }}][harga_per_ekor]"
                               class="bird-price" min="1" step="1"
                               value="{{ $oldItem['harga_per_ekor'] ?? '' }}" required>
                    </div>
                    <strong class="bird-subtotal">Rp0</strong>
                    <button type="button" class="remove-bird btn btn-danger">Hapus</button>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn btn-secondary" id="add-bird">+ Tambah Ekor</button>
        <div class="totals">
            <span>Total jumlah: <strong id="total-heads">0 ekor</strong></span>
            <span>Total berat: <strong id="total-weight">0 kg</strong></span>
            <span>Total transaksi: <strong id="total-sale">Rp0</strong></span>
        </div>
    </div>

    <div class="card">
        <h2>Pembayaran</h2>
        <div class="form-grid">
            <div>
                <label for="metode_pembayaran">Metode Pembayaran</label>
                <select name="metode_pembayaran" id="metode_pembayaran" required>
                    <option value="tunai" @selected(old('metode_pembayaran', 'tunai') === 'tunai')>Tunai</option>
                    <option value="transfer" @selected(old('metode_pembayaran') === 'transfer')>Transfer</option>
                    <option value="qris" @selected(old('metode_pembayaran') === 'qris')>QRIS</option>
                </select>
            </div>
            <div>
                <label for="jumlah_dibayar">Jumlah Dibayar (Rp)</label>
                <input type="number" name="jumlah_dibayar" id="jumlah_dibayar"
                       min="0" step="0.01" value="{{ old('jumlah_dibayar', 0) }}" required>
                <small id="payment-help" class="muted">Masukkan uang yang diterima dari pelanggan.</small>
            </div>
        </div>
        <div class="totals">
            <span>Kembalian: <strong id="change">Rp0</strong></span>
        </div>
    </div>

    <div class="actions" style="justify-content:flex-end">
        <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit">Simpan Transaksi & Lanjut ke Struk</button>
    </div>
</form>

<style>
    .form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
    .bird-row {
        display:grid;
        grid-template-columns:80px minmax(130px,1fr) minmax(160px,1fr) 130px auto;
        align-items:end;
        gap:12px;
        padding:14px 0;
        border-bottom:1px solid #e5e9ee;
    }
    .bird-row > strong { align-self:center; }
    .bird-row label { margin-top:0; }
    .bird-row input { min-width:0; }
    .totals { display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:18px; }
    @media(max-width:800px) { .bird-row { grid-template-columns:1fr 1fr; } }
    @media(max-width:600px) { .form-grid { grid-template-columns:1fr; } }
    @media print { .topbar, .sidebar, .actions { display:none !important; } }
</style>

<script>
    const rowsContainer = document.getElementById('bird-rows');
    const amountInput = document.getElementById('jumlah_dibayar');
    const paymentMethod = document.getElementById('metode_pembayaran');
    const paymentHelp = document.getElementById('payment-help');
    let paymentEdited = {{ old('jumlah_dibayar') !== null ? 'true' : 'false' }};

    function rupiah(value) {
        return 'Rp' + Math.round(value).toLocaleString('id-ID');
    }

    function updateTransaction() {
        const rows = [...rowsContainer.querySelectorAll('.bird-row')];
        let totalHeads = 0;
        let totalWeight = 0;
        let totalPrice = 0;

        rows.forEach((row, index) => {
            row.querySelector('.bird-number').textContent = 'Ekor ' + (index + 1);
            const weight = parseFloat(row.querySelector('.bird-weight').value) || 0;
            const price = parseFloat(row.querySelector('.bird-price').value) || 0;
            if (weight > 0) {
                totalHeads++;
                totalWeight += weight;
                totalPrice += price;
            }
            row.querySelector('.bird-subtotal').textContent = rupiah(weight > 0 ? price : 0);
            row.querySelector('.remove-bird').hidden = rows.length === 1;
        });

        document.getElementById('total-heads').textContent = totalHeads + ' ekor';
        document.getElementById('total-weight').textContent = totalWeight.toLocaleString('id-ID') + ' kg';
        document.getElementById('total-sale').textContent = rupiah(totalPrice);

        if (!paymentEdited || paymentMethod.value !== 'tunai') {
            amountInput.value = totalPrice.toFixed(2);
        }
        amountInput.readOnly = paymentMethod.value !== 'tunai';
        paymentHelp.textContent = paymentMethod.value === 'tunai'
            ? 'Masukkan uang yang diterima; pembayaran harus menutup total transaksi.'
            : 'Pembayaran non-tunai harus sama dengan total transaksi.';
        document.getElementById('change').textContent =
            rupiah(Math.max(0, (parseFloat(amountInput.value) || 0) - totalPrice));
    }

    document.getElementById('add-bird').addEventListener('click', function () {
        const index = rowsContainer.querySelectorAll('.bird-row').length;
        const row = document.createElement('div');
        row.className = 'bird-row';
        row.innerHTML = `
            <strong class="bird-number">Ekor ${index + 1}</strong>
            <input type="hidden" name="items[${index}][produk_id]" value="{{ $produk->id }}">
            <input type="hidden" name="items[${index}][jumlah_ekor]" value="1">
            <div><label>Berat (kg)</label><input type="number" name="items[${index}][jumlah_kg]" class="bird-weight" min="0.01" step="0.01" required></div>
            <div><label>Harga per ekor (Rp)</label><input type="number" name="items[${index}][harga_per_ekor]" class="bird-price" min="1" step="1" required></div>
            <strong class="bird-subtotal">Rp0</strong>
            <button type="button" class="remove-bird btn btn-danger">Hapus</button>
        `;
        rowsContainer.appendChild(row);
        updateTransaction();
    });

    rowsContainer.addEventListener('input', updateTransaction);
    rowsContainer.addEventListener('click', function (event) {
        if (event.target.matches('.remove-bird')) {
            event.target.closest('.bird-row').remove();
            updateTransaction();
        }
    });
    amountInput.addEventListener('input', function () {
        paymentEdited = true;
        updateTransaction();
    });
    paymentMethod.addEventListener('change', updateTransaction);
    updateTransaction();
</script>
@endsection
