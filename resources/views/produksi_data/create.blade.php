
@extends('layouts.app')

@section('title', 'Catat Produksi')

@section('content')

<style>
    .production-form-container {
        max-width: 1000px;
    }

    .form-heading {
        margin-bottom: 24px;
    }

    .form-heading h1 {
        color: #263B31;
        font-size: 26px;
        font-weight: 700;
        margin: 0 0 7px;
    }

    .form-heading p {
        color: #66776D;
        font-size: 14px;
        margin: 0;
    }

    .form-card {
        background: #fff;
        border: 1px solid #E5ECE7;
        border-radius: 14px;
        padding: 28px;
        box-shadow: 0 3px 12px rgba(38,59,49,.04);
    }

    .form-section {
        margin-bottom: 25px;
    }

    .form-section h3 {
        color: #28664F;
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #E5ECE7;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 18px 22px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group label {
        color: #34483C;
        font-size: 13px;
        font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 11px 13px;
        border: 1px solid #DCE5DE;
        border-radius: 8px;
        background: #fff;
        color: #263B31;
        font-size: 13px;
        outline: none;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #39765F;
        box-shadow: 0 0 0 3px rgba(57,118,95,.10);
    }

    .form-group textarea {
        min-height: 90px;
        resize: vertical;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .product-row {
        display: grid;
        grid-template-columns: 1.4fr 1fr auto;
        gap: 13px;
        align-items: end;
        background: #F8FAF8;
        border: 1px solid #E5ECE7;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 12px;
    }

    .btn-add {
        background: #EAF3ED;
        color: #28664F;
        border: 1px solid #D5E5D9;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-add:hover {
        background: #DCECE0;
    }

    .btn-remove {
        background: #FFF0EF;
        color: #B94E48;
        border: 1px solid #F1D5D2;
        border-radius: 8px;
        padding: 11px 13px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-remove:hover {
        background: #FCE1DE;
    }

    .total-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #EAF3ED;
        border: 1px solid #D8E8DC;
        border-radius: 10px;
        padding: 16px 18px;
        margin-top: 16px;
    }

    .total-box span {
        color: #28664F;
        font-size: 13px;
        font-weight: 600;
    }

    .total-box strong {
        color: #28664F;
        font-size: 21px;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #E5ECE7;
    }

    .btn-save,
    .btn-back {
        border-radius: 8px;
        padding: 11px 20px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: none;
    }

    .btn-save {
        background: #28664F;
        color: white;
    }

    .btn-save:hover {
        background: #1F513E;
    }

    .btn-back {
        background: #EEF3EF;
        color: #34483C;
    }

    .error-message {
        color: #C0392B;
        font-size: 12px;
    }

    .stock-info {
        background: #F1F7F2;
        border: 1px solid #DCE9DE;
        border-radius: 9px;
        padding: 13px 15px;
        margin-top: 16px;
        color: #28664F;
        font-size: 13px;
    }

    .stock-info strong {
        font-weight: 700;
    }

    @media(max-width:650px) {
        .form-card {
            padding: 20px;
        }

        .form-grid,
        .product-row {
            grid-template-columns: 1fr;
        }

        .full-width {
            grid-column: auto;
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions a,
        .form-actions button {
            text-align: center;
        }
    }
</style>

<div class="production-form-container">

    <div class="form-heading">
        <h1>Catat Produksi</h1>
        <p>Masukkan informasi penggunaan bahan baku dan seluruh hasil produksi.</p>
    </div>

    <div class="form-card">

        <form method="POST" action="{{ route('produksi-data.store') }}">
            @csrf

            {{-- INFORMASI PRODUKSI --}}
            <div class="form-section">

                <h3>Informasi Produksi</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Tanggal Produksi</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="{{ old('tanggal', date('Y-m-d')) }}"
                            required
                        >

                        @error('tanggal')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Target Produksi (kg)</label>

                        <input
                            type="number"
                            name="target_produksi_kg"
                            min="0"
                            step="0.01"
                            value="{{ old('target_produksi_kg', 0) }}"
                        >

                        @error('target_produksi_kg')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                </div>
            </div>

            {{-- PENGGUNAAN BAHAN BAKU --}}
            <div class="form-section">

                <h3>Penggunaan Bahan Baku</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Bahan Baku yang Digunakan</label>

                        <select name="bahan_baku_id" required>
                            <option value="">Pilih bahan baku</option>

                            @foreach($bahan as $b)
                                <option
                                    value="{{ $b->id }}"
                                    data-stok-ekor="{{ $b->stok_ekor }}"
                                    data-berat-per-ekor="{{ $b->stok_ekor > 0 ? number_format((float) $b->stok_kg / $b->stok_ekor, 6, '.', '') : 0 }}"
                                    {{ old('bahan_baku_id') == $b->id ? 'selected' : '' }}
                                >
                                    {{ $b->nama_bahan }} — {{ number_format($b->stok_ekor) }} ekor tersedia
                                </option>
                            @endforeach
                        </select>

                        @error('bahan_baku_id')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Jumlah Ayam Digunakan (ekor)</label>

                        <input
                            type="number"
                            name="jumlah_ekor"
                            min="1"
                            step="1"
                            value="{{ old('jumlah_ekor') }}"
                            placeholder="Contoh: 100"
                            id="jumlah_ekor"
                            required
                        >

                        @error('jumlah_ekor')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Berat Ayam Digunakan (kg) — otomatis</label>

                        <input
                            type="number"
                            id="berat_bahan_kg"
                            value="0.00"
                            readonly
                        >

                        @error('berat_bahan_kg')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                </div>

                <div class="stock-info">
                    <strong>Perhatian:</strong>
                    Berat dihitung otomatis dari jumlah ekor dikali rata-rata berat per ekor pada stok saat ini.
                    Berat tidak dapat diubah manual dan jumlah ekor serta kg akan mengurangi stok setelah produksi disimpan.
                </div>

            </div>

            {{-- HASIL PRODUKSI --}}
            <div class="form-section">

                <h3>Hasil Produksi</h3>

                <p style="font-size:13px;color:#66776D;margin-top:-8px;margin-bottom:17px;">
                    Tambahkan semua jenis produk yang dihasilkan dari proses produksi ini.
                </p>

                <div id="product-container">

                    @php
                        $oldProduk = old('produk_id', ['']);
                        $oldBerat = old('berat_hasil_kg', ['']);
                        $oldEkorHasil = old('jumlah_ekor_hasil', []);
                    @endphp

                    @foreach($oldProduk as $index => $oldId)

                        <div class="product-row">

                            <div class="form-group">
                                <label>Jenis Produk</label>

                                <select name="produk_id[]" required>
                                    <option value="">Pilih produk</option>

                                    @foreach($produk as $p)
                                        <option
                                            value="{{ $p->id }}"
                                            data-whole-chicken="{{ mb_strtolower(trim($p->nama_produk)) === 'ayam utuh' || mb_strtolower(trim($p->kategori ?? '')) === 'utuh' ? '1' : '0' }}"
                                            {{ $oldId == $p->id ? 'selected' : '' }}
                                        >
                                            {{ $p->nama_produk }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Berat Hasil (kg)</label>

                                <input
                                    type="number"
                                    name="berat_hasil_kg[]"
                                    min="0.01"
                                    step="0.01"
                                    value="{{ $oldBerat[$index] ?? '' }}"
                                    placeholder="Contoh: 600"
                                    required
                                    class="berat-produk"
                                >
                            </div>

                            <div class="form-group whole-chicken-count" hidden>
                                <label>Jumlah Ayam Utuh (ekor)</label>
                                <input type="number" class="head-count-display" min="1" step="1"
                                       value="{{ $oldEkorHasil[$index] ?? '' }}" disabled>
                            </div>
                            <input type="hidden" name="jumlah_ekor_hasil[]"
                                   class="head-count-value" value="{{ $oldEkorHasil[$index] ?? 0 }}">

                            <button
                                type="button"
                                class="btn-remove"
                                onclick="hapusProduk(this)"
                                style="{{ count($oldProduk) === 1 ? 'visibility:hidden;' : '' }}"
                            >
                                Hapus
                            </button>

                        </div>

                    @endforeach

                </div>

                <button
                    type="button"
                    class="btn-add"
                    onclick="tambahProduk()"
                >
                    + Tambah Jenis Produk
                </button>

                <div class="total-box">
                    <span>Total Hasil Produksi</span>
                    <strong id="total-hasil">0,00 kg</strong>
                </div>

                @error('produk_id')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('berat_hasil_kg')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('produk_id.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('berat_hasil_kg.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

            </div>

            {{-- KETERANGAN --}}
            <div class="form-section">

                <h3>Keterangan</h3>

                <div class="form-group">
                    <textarea
                        name="keterangan"
                        placeholder="Tambahkan catatan produksi jika diperlukan..."
                    >{{ old('keterangan') }}</textarea>
                </div>

            </div>

            {{-- TOMBOL --}}
            <div class="form-actions">

                <a
                    class="btn-back"
                    href="{{ route('produksi-data.index') }}"
                >
                    Kembali
                </a>

                <button type="submit" class="btn-save">
                    Simpan Produksi
                </button>

            </div>

        </form>

    </div>

</div>

<script>
    function tambahProduk() {

        const container = document.getElementById('product-container');

        const row = document.createElement('div');

        row.className = 'product-row';

        row.innerHTML = `
            <div class="form-group">
                <label>Jenis Produk</label>

                <select name="produk_id[]" required>
                    <option value="">Pilih produk</option>

                    @foreach($produk as $p)
                        <option value="{{ $p->id }}" data-whole-chicken="{{ mb_strtolower(trim($p->nama_produk)) === 'ayam utuh' || mb_strtolower(trim($p->kategori ?? '')) === 'utuh' ? '1' : '0' }}">
                            {{ $p->nama_produk }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Berat Hasil (kg)</label>

                <input
                    type="number"
                    name="berat_hasil_kg[]"
                    min="0.01"
                    step="0.01"
                    placeholder="Contoh: 100"
                    required
                    class="berat-produk"
                >
            </div>

            <div class="form-group whole-chicken-count" hidden>
                <label>Jumlah Ayam Utuh (ekor)</label>
                <input type="number" class="head-count-display" min="1" step="1" disabled>
            </div>
            <input type="hidden" name="jumlah_ekor_hasil[]" class="head-count-value" value="0">

            <button
                type="button"
                class="btn-remove"
                onclick="hapusProduk(this)"
            >
                Hapus
            </button>
        `;

        container.appendChild(row);

        aturJumlahAyamUtuh(row);
        row.querySelector('select[name="produk_id[]"]').addEventListener('change', function () {
            aturJumlahAyamUtuh(row);
        });
        row.querySelector('.head-count-display').addEventListener('input', function () {
            row.querySelector('.head-count-value').value = this.value || 0;
        });
        aturTombolHapus();
        hitungTotal();
    }

    function hapusProduk(button) {

        const container = document.getElementById('product-container');

        if (container.children.length <= 1) {
            return;
        }

        button.closest('.product-row').remove();

        aturTombolHapus();
        hitungTotal();
    }

    function aturTombolHapus() {

        const rows = document.querySelectorAll('.product-row');

        rows.forEach(row => {
            const button = row.querySelector('.btn-remove');

            button.style.visibility =
                rows.length === 1 ? 'hidden' : 'visible';
        });
    }

    function hitungTotal() {

        const inputs = document.querySelectorAll('.berat-produk');

        let total = 0;

        inputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        document.getElementById('total-hasil').textContent =
            total.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' kg';
    }

    function aturJumlahAyamUtuh(row) {
        const select = row.querySelector('select[name="produk_id[]"]');
        const isWholeChicken = select.options[select.selectedIndex]?.dataset.wholeChicken === '1';
        const group = row.querySelector('.whole-chicken-count');
        const display = row.querySelector('.head-count-display');
        const value = row.querySelector('.head-count-value');

        group.hidden = !isWholeChicken;
        display.disabled = !isWholeChicken;
        display.required = isWholeChicken;
        if (!isWholeChicken) {
            display.value = '';
            value.value = 0;
        } else {
            value.value = display.value || 0;
        }
    }

    function hitungBeratAyam() {
        const select = document.querySelector('select[name="bahan_baku_id"]');
        const option = select.options[select.selectedIndex];
        const jumlah = parseInt(document.getElementById('jumlah_ekor').value, 10) || 0;
        const beratPerEkor = parseFloat(option?.dataset.beratPerEkor) || 0;
        document.getElementById('berat_bahan_kg').value =
            (jumlah * beratPerEkor).toFixed(2);
    }

    document.addEventListener('input', function(event) {

        if (event.target.classList.contains('berat-produk')) {
            hitungTotal();
        }

        if (event.target.id === 'jumlah_ekor') {
            hitungBeratAyam();
        }

    });

    document.querySelectorAll('.product-row').forEach(row => {
        aturJumlahAyamUtuh(row);
        row.querySelector('select[name="produk_id[]"]').addEventListener('change', function () {
            aturJumlahAyamUtuh(row);
        });
        row.querySelector('.head-count-display').addEventListener('input', function () {
            row.querySelector('.head-count-value').value = this.value || 0;
        });
    });

    document.querySelector('select[name="bahan_baku_id"]').addEventListener('change', hitungBeratAyam);
    hitungBeratAyam();
    aturTombolHapus();
    hitungTotal();
</script>

@endsection
