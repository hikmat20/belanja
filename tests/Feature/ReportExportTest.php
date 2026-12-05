<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(): User
    {
        return User::create(['name' => 'Suami', 'username' => 'suami', 'password' => 'belanja123']);
    }

    /**
     * @param  array<int, array{name: string, price: float, qty?: float}>  $items
     */
    private function shopping(User $user, string $date, string $category, array $items): Transaction
    {
        $total = 0.0;
        $prepared = [];

        foreach ($items as $item) {
            $qty = (float) ($item['qty'] ?? 1);
            $subtotal = $item['price'] * $qty;
            $total += $subtotal;
            $prepared[] = [
                'name' => $item['name'],
                'category_name' => $category,
                'qty' => $qty,
                'unit' => 'pcs',
                'price' => $item['price'],
                'subtotal' => $subtotal,
            ];
        }

        $transaction = Transaction::create(['user_id' => $user->id, 'shopped_on' => $date, 'total' => $total]);
        $transaction->items()->createMany($prepared);

        return $transaction;
    }

    public function test_guest_cannot_download_or_print_reports(): void
    {
        $this->get('/laporan/ekspor')->assertRedirect('/login');
        $this->get('/laporan/cetak')->assertRedirect('/login');
    }

    public function test_csv_contains_the_items_of_the_selected_month(): void
    {
        $user = $this->user();
        $this->shopping($user, '2026-12-03', 'Sembako', [['name' => 'Beras', 'price' => 15000, 'qty' => 2]]);
        $this->shopping($user, '2026-11-20', 'Sembako', [['name' => 'Gula', 'price' => 18000]]);

        $response = $this->actingAs($user)->get('/laporan/ekspor?bulan=2026-12');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('belanja-2026-12.csv', $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Tanggal;Kategori;Barang;Qty;Satuan;"Harga Satuan";Subtotal', $csv);
        $this->assertStringContainsString('03/12/2026;Sembako;Beras;2;pcs;15000;30000', $csv);
        $this->assertStringContainsString('Total;30000', $csv);
        $this->assertStringNotContainsString('Gula', $csv);
    }

    public function test_csv_neutralises_cells_that_look_like_excel_formulas(): void
    {
        $user = $this->user();
        $this->shopping($user, '2026-12-03', '=Sembako', [['name' => '=1+1', 'price' => 1000]]);

        $csv = $this->actingAs($user)->get('/laporan/ekspor?bulan=2026-12')->streamedContent();

        $this->assertStringContainsString("'=Sembako", $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString(';=Sembako', $csv);
        $this->assertStringNotContainsString(';=1+1', $csv);
    }

    public function test_csv_for_a_month_without_shopping_only_has_header_and_total(): void
    {
        $user = $this->user();

        $csv = $this->actingAs($user)->get('/laporan/ekspor?bulan=2026-01')->streamedContent();

        $this->assertStringContainsString('Tanggal;Kategori;Barang', $csv);
        $this->assertStringContainsString('Total;0', $csv);
    }

    public function test_print_report_shows_summary_categories_and_transactions(): void
    {
        $user = $this->user();
        $this->shopping($user, '2026-12-03', 'Sembako', [
            ['name' => 'Beras', 'price' => 15000, 'qty' => 2],
            ['name' => 'Telur', 'price' => 28000],
        ]);
        $this->shopping($user, '2026-12-05', 'Sayur', [['name' => 'Bayam', 'price' => 5000]]);

        $this->actingAs($user)->get('/laporan/cetak?bulan=2026-12')
            ->assertOk()
            ->assertSee('Laporan Belanja')
            ->assertSee('Desember 2026')
            ->assertSee('Sembako')
            ->assertSee('Sayur')
            ->assertSee('Rp 63.000')
            ->assertSee('2 transaksi')
            ->assertSee('Suami')
            ->assertSee('Cetak / Simpan PDF');
    }

    public function test_report_page_links_to_export_and_print_for_the_selected_month(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/laporan?bulan=2026-12')
            ->assertOk()
            ->assertSee('/laporan/ekspor?bulan=2026-12')
            ->assertSee('/laporan/cetak?bulan=2026-12');
    }
}
