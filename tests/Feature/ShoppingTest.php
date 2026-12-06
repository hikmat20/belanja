<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_user_can_record_and_delete_a_transaction(): void
    {
        $user = User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);
        $this->seed(MasterDataSeeder::class);
        $item = Item::where('name', 'Yupi')->firstOrFail();

        $this->actingAs($user)->post('/belanja', [
            'shopped_on' => '2026-12-01',
            'user_id' => $user->id,
            'lines' => [$item->id => ['qty' => 2, 'price' => 8000]],
        ])->assertRedirect('/riwayat')->assertSessionHas('ok', 'Tersimpan: 1 barang · Rp 16.000');

        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'total' => 16000]);
        $this->assertDatabaseHas('transaction_items', ['name' => 'Yupi', 'subtotal' => 16000]);

        $tx = Transaction::firstOrFail();
        $this->actingAs($user)->get('/riwayat')->assertOk()->assertSee('Yupi');
        $this->actingAs($user)->delete('/riwayat/'.$tx->id)->assertRedirect('/riwayat');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_save_from_the_form_returns_a_summary_notification(): void
    {
        $user = User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);
        $this->seed(MasterDataSeeder::class);
        $item = Item::where('name', 'Yupi')->firstOrFail();

        $this->actingAs($user)->postJson('/belanja', [
            'shopped_on' => '2026-12-01',
            'user_id' => $user->id,
            'lines' => [$item->id => ['qty' => 2, 'price' => 8000]],
        ])->assertOk()->assertJson([
            'ok' => true,
            'message' => 'Tersimpan: 1 barang · Rp 16.000',
        ])->assertJsonPath('redirect', route('riwayat'));
    }

    public function test_transaction_requires_at_least_one_item(): void
    {
        $user = User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);

        $this->actingAs($user)->post('/belanja', ['shopped_on' => '2026-12-01', 'user_id' => $user->id])
            ->assertSessionHasErrors('lines');
    }
}
