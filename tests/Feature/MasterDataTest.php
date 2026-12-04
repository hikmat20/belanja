<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(MasterDataSeeder::class);
    }

    private function user(): User
    {
        return User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);
    }

    public function test_guest_is_redirected_to_login_from_every_page(): void
    {
        foreach (['/', '/belanja', '/riwayat', '/barang', '/laporan', '/pengaturan'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $user = $this->user();
        $category = Category::create(['name' => 'Kebutuhan Dapur', 'sort_order' => 99]);
        Item::create([
            'category_id' => $category->id,
            'name' => 'Minyak Goreng',
            'unit' => 'botol',
            'is_active' => true,
        ]);

        $this->actingAs($user)->from('/barang')->delete('/kategori/'.$category->id)
            ->assertRedirect('/barang')
            ->assertSessionHas('warn');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $user = $this->user();
        $category = Category::create(['name' => 'Kategori Kosong', 'sort_order' => 98]);

        $this->actingAs($user)->from('/barang')->delete('/kategori/'.$category->id)
            ->assertRedirect('/barang')
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_renaming_a_category_updates_history_snapshots(): void
    {
        $user = $this->user();
        $category = Category::create(['name' => 'Sabun Lama', 'sort_order' => 97]);
        $item = Item::create([
            'category_id' => $category->id,
            'name' => 'Sabun Mandi',
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'client_uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'shopped_on' => '2026-12-04',
            'total' => 8000,
        ]);

        $line = TransactionItem::create([
            'transaction_id' => $transaction->id,
            'item_id' => $item->id,
            'name' => 'Sabun Mandi',
            'category_name' => 'Sabun Lama',
            'qty' => 2,
            'unit' => 'pcs',
            'price' => 4000,
            'subtotal' => 8000,
        ]);

        $this->actingAs($user)->put('/kategori/'.$category->id, ['name' => 'Sabun Baru'])
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('transaction_items', [
            'id' => $line->id,
            'category_name' => 'Sabun Baru',
        ]);
    }

    public function test_toggling_item_off_hides_it_from_shopping_form(): void
    {
        $user = $this->user();
        $item = Item::where('name', 'Downy')->firstOrFail();

        $this->actingAs($user)->patch('/barang/'.$item->id.'/toggle')->assertSessionHas('ok');
        $this->assertFalse($item->fresh()->is_active);

        $this->actingAs($user)->get('/belanja')->assertOk()->assertDontSee('Downy');
    }
}
