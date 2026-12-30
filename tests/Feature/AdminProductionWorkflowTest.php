<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailPenerimaan;
use App\Models\PemakaianBahanBaku;
use App\Models\Penerimaan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\StokProduk;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_reception_weight_is_calculated_from_live_bird_count(): void
    {
        $staff = User::factory()->create(['role' => 'produksi']);
        $supplier = Supplier::create(['nama_supplier' => 'Supplier Utama']);
        $chicken = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'stok_ekor' => 0,
            'stok_kg' => 0,
        ]);

        $response = $this->actingAs($staff)->post('/penerimaan', [
            'supplier_id' => $supplier->id,
            'tanggal' => '2026-12-30',
            'bahan_baku_id' => $chicken->id,
            'jumlah_ekor' => 100,
            'jumlah_mati' => 20,
            'berat_per_ekor_kg' => 0.8,
            'harga_total' => 1600000,
        ]);

        $response->assertRedirect(route('penerimaan.index'));
        $this->assertDatabaseHas('detail_penerimaan', [
            'jumlah_ekor' => 100,
            'berat_kg' => 64,
            'berat_per_ekor_kg' => 0.8,
        ]);
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $chicken->id,
            'stok_ekor' => 80,
            'stok_kg' => 64,
        ]);
    }

    public function test_production_weight_ignores_manual_values_and_tracks_whole_chicken_count(): void
    {
        $staff = User::factory()->create(['role' => 'produksi']);
        $chicken = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'stok_ekor' => 10,
            'stok_kg' => 8,
        ]);
        $wholeChicken = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
        ]);

        $response = $this->actingAs($staff)->post('/produksi-data', [
            'tanggal' => '2026-12-30',
            'bahan_baku_id' => $chicken->id,
            'jumlah_ekor' => 2,
            'berat_bahan_kg' => 999,
            'produk_id' => [$wholeChicken->id],
            'berat_hasil_kg' => [1.6],
            'jumlah_ekor_hasil' => [2],
            'target_produksi_kg' => 0,
        ]);

        $response->assertRedirect(route('produksi-data.index'));
        $this->assertDatabaseHas('produksi', ['total_bahan_kg' => 1.6]);
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $chicken->id,
            'stok_ekor' => 8,
            'stok_kg' => 6.4,
        ]);
        $this->assertDatabaseHas('hasil_produksi', [
            'produk_id' => $wholeChicken->id,
            'jumlah_ekor' => 2,
        ]);
        $this->assertDatabaseHas('stok_produk', [
            'produk_id' => $wholeChicken->id,
            'jumlah_ekor' => 2,
            'jumlah_kg' => 1.6,
        ]);
        $this->assertSame(2, PemakaianBahanBaku::firstOrFail()->jumlah_ekor);
    }

    public function test_production_form_displays_readonly_computed_weight_and_whole_chicken_count(): void
    {
        $staff = User::factory()->create(['role' => 'produksi']);
        BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'stok_ekor' => 10,
            'stok_kg' => 8,
        ]);
        Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
        ]);

        $this->actingAs($staff)
            ->get('/produksi-data/create')
            ->assertOk()
            ->assertSee('Berat Ayam Digunakan (kg) — otomatis')
            ->assertSee('readonly', false)
            ->assertSee('Jumlah Ayam Utuh (ekor)');
    }

    public function test_whole_chicken_transaction_charges_per_bird_and_prints_receipt(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $wholeChicken = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
        ]);
        StokProduk::create([
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 3,
            'jumlah_ekor' => 2,
        ]);

        $response = $this->actingAs($admin)->post('/transaksi/ayam-utuh', [
            'tanggal' => '2026-12-30',
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 120000,
            'items' => [
                [
                    'produk_id' => $wholeChicken->id,
                    'jumlah_ekor' => 1,
                    'jumlah_kg' => 1.4,
                    'harga_per_ekor' => 50000,
                ],
                [
                    'produk_id' => $wholeChicken->id,
                    'jumlah_ekor' => 1,
                    'jumlah_kg' => 1.6,
                    'harga_per_ekor' => 60000,
                ],
            ],
        ]);

        $response->assertRedirect();
        $sale = Penjualan::firstOrFail();
        $this->assertSame('110000.00', $sale->total_harga);
        $this->assertSame('10000.00', $sale->kembalian);
        $this->assertDatabaseHas('stok_produk', [
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 0,
            'jumlah_ekor' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('penjualan.receipt', $sale))
            ->assertOk()
            ->assertSee($sale->kode_penjualan)
            ->assertSee('Cetak Struk')
            ->assertSee('110.000');
    }

    public function test_regular_transaction_uses_product_price_and_does_not_allow_editing_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Produk::create([
            'nama_produk' => 'Dada Ayam',
            'kategori' => 'Potongan',
            'satuan' => 'kg',
            'harga_jual' => 30000,
        ]);
        StokProduk::create([
            'produk_id' => $product->id,
            'jumlah_kg' => 5,
        ]);

        $this->actingAs($admin)
            ->get('/transaksi/create')
            ->assertOk()
            ->assertSee('tidak dapat diubah di transaksi')
            ->assertSee('readonly', false);

        $this->actingAs($admin)->post('/transaksi', [
            'tanggal' => '2026-12-30',
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 60000,
            'items' => [[
                'produk_id' => $product->id,
                'jumlah_kg' => 2,
                'harga_per_kg' => 1,
            ]],
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('detail_penjualan', [
            'produk_id' => $product->id,
            'jumlah_kg' => 2,
            'harga_per_kg' => 30000,
            'subtotal' => 60000,
        ]);
    }

    public function test_admin_can_update_product_stock_from_product_edit_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $wholeChicken = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
        ]);
        StokProduk::create([
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 16,
            'jumlah_ekor' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('produk.edit', $wholeChicken))
            ->assertOk()
            ->assertSee('Stok Produk (Kg)')
            ->assertSee('Jumlah Ayam Utuh (Ekor)');

        $this->put(route('produk.update', $wholeChicken), [
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
            'harga_jual' => 0,
            'batas_minimum_kg' => 10,
            'stok_kg' => 20.5,
            'stok_ekor' => 12,
        ])->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('stok_produk', [
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 20.5,
            'jumlah_ekor' => 12,
        ]);
    }

    public function test_admin_can_set_initial_stock_when_creating_a_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('produk.create'))
            ->assertOk()
            ->assertSee('Stok Awal (Kg)')
            ->assertSee('Jumlah Ayam Utuh (Ekor)');

        $this->post(route('produk.store'), [
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
            'harga_jual' => 0,
            'batas_minimum_kg' => 10,
            'stok_kg' => 18.5,
            'stok_ekor' => 15,
        ])->assertRedirect(route('produk.index'))
            ->assertSessionHasNoErrors();

        $product = Produk::where('nama_produk', 'Ayam Utuh')->firstOrFail();
        $this->assertDatabaseHas('stok_produk', [
            'produk_id' => $product->id,
            'jumlah_kg' => 18.5,
            'jumlah_ekor' => 15,
        ]);
    }

    public function test_admin_dashboard_compares_supplier_price_and_received_weight(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::create(['nama_supplier' => 'Peternak Sejahtera']);
        $chicken = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
        ]);
        $reception = Penerimaan::create([
            'kode_penerimaan' => 'TRM-001',
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'tanggal' => '2026-12-30',
        ]);
        DetailPenerimaan::create([
            'penerimaan_id' => $reception->id,
            'bahan_baku_id' => $chicken->id,
            'jumlah_ekor' => 50,
            'berat_kg' => 40,
            'berat_per_ekor_kg' => 0.8,
            'harga_total' => 800000,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Perbandingan Harga Supplier')
            ->assertSee('Peternak Sejahtera')
            ->assertSee('40,00 kg dikirim')
            ->assertSee('Rp 20.000/kg');
    }

    public function test_supplier_price_can_be_corrected_and_is_used_for_dashboard_comparison(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::create([
            'nama_supplier' => 'Supplier Harga Tetap',
            'harga_per_kg' => 25000,
        ]);
        $chicken = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
        ]);
        $reception = Penerimaan::create([
            'kode_penerimaan' => 'TRM-002',
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'tanggal' => '2026-12-30',
        ]);
        DetailPenerimaan::create([
            'penerimaan_id' => $reception->id,
            'bahan_baku_id' => $chicken->id,
            'jumlah_ekor' => 10,
            'berat_kg' => 8,
            'harga_total' => 160000,
        ]);

        $this->actingAs($admin)
            ->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('Harga Ayam per Kg (Rp)')
            ->assertSee('value="25000"', false);

        $this->put(route('suppliers.update', $supplier), [
            'nama_supplier' => $supplier->nama_supplier,
            'harga_per_kg' => 27000,
        ])->assertRedirect(route('suppliers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'harga_per_kg' => 27000,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Supplier Harga Tetap')
            ->assertSee('8,00 kg dikirim')
            ->assertSee('Rp 27.000/kg');
    }

    public function test_underpayment_is_rejected_without_changing_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $wholeChicken = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'kg',
        ]);
        StokProduk::create([
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 1,
            'jumlah_ekor' => 1,
        ]);

        $this->actingAs($admin)->from('/transaksi/ayam-utuh/create')
            ->post('/transaksi/ayam-utuh', [
                'tanggal' => '2026-12-30',
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 40000,
                'items' => [[
                    'produk_id' => $wholeChicken->id,
                    'jumlah_ekor' => 1,
                    'jumlah_kg' => 1,
                    'harga_per_ekor' => 50000,
                ]],
            ])
            ->assertRedirect('/transaksi/ayam-utuh/create')
            ->assertSessionHasErrors('jumlah_dibayar');

        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseHas('stok_produk', [
            'produk_id' => $wholeChicken->id,
            'jumlah_kg' => 1,
            'jumlah_ekor' => 1,
        ]);
    }
}
