<?php

namespace Tests\Feature;

use App\Models\DetailPenjualan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_filters_sales_by_month_and_shows_best_selling_products(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $product = Produk::create(['nama_produk' => 'Ayam Potong']);
        $otherProduct = Produk::create(['nama_produk' => 'Sayap Ayam']);

        $this->recordSale($owner, $product, 'SALE-DEC', '2026-12-10', 300000, 10);
        $this->recordSale($owner, $otherProduct, 'SALE-NOV', '2026-11-10', 200000, 20);

        $response = $this->actingAs($owner)->get('/dashboard?periode=bulan&bulan=2026-12');

        $response->assertOk()
            ->assertSee('Ayam Potong')
            ->assertDontSee('Sayap Ayam')
            ->assertSee('Rp 300.000');
    }

    public function test_owner_transaction_report_filters_by_date_range(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $product = Produk::create(['nama_produk' => 'Ayam Potong']);

        $this->recordSale($owner, $product, 'SALE-IN', '2026-12-10', 300000, 10);
        $this->recordSale($owner, $product, 'SALE-OUT', '2026-11-10', 200000, 5);

        $response = $this->actingAs($owner)->get(
            '/laporan?tab=penjualan&tanggal_mulai=2026-12-01&tanggal_akhir=2026-12-31'
        );

        $response->assertOk()
            ->assertSee('SALE-IN')
            ->assertDontSee('SALE-OUT');
    }

    private function recordSale(
        User $owner,
        Produk $product,
        string $code,
        string $date,
        int $total,
        int $quantity
    ): void {
        $sale = Penjualan::create([
            'kode_penjualan' => $code,
            'user_id' => $owner->id,
            'tanggal' => $date,
            'total_harga' => $total,
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $sale->id,
            'produk_id' => $product->id,
            'jumlah_kg' => $quantity,
            'harga_per_kg' => $total / $quantity,
            'subtotal' => $total,
        ]);
    }
}
