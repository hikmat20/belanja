<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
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

    /**
     * @return array{uuid: string, shopped_on: string, user_id: int, lines: array<int, array{item_id: int, qty: int, price: int}>}
     */
    private function entry(User $user, int $itemId, int $qty = 2, int $price = 8000, ?string $uuid = null): array
    {
        return [
            'uuid' => $uuid ?? (string) Str::uuid(),
            'shopped_on' => '2026-12-04',
            'user_id' => $user->id,
            'lines' => [['item_id' => $itemId, 'qty' => $qty, 'price' => $price]],
        ];
    }

    public function test_layout_shows_a_network_status_badge(): void
    {
        $this->actingAs($this->user())->get('/')
            ->assertOk()
            ->assertSee('data-net', false);
    }

    public function test_guest_cannot_sync_offline_entries(): void
    {
        $this->postJson('/belanja/offline', ['entries' => []])->assertUnauthorized();
    }

    public function test_offline_entries_are_saved_with_their_client_uuid(): void
    {
        $user = $this->user();
        $yupi = Item::where('name', 'Yupi')->firstOrFail();
        $susu = Item::where('name', 'Susu Ultra Milk')->firstOrFail();

        $response = $this->actingAs($user)->postJson('/belanja/offline', [
            'entries' => [
                $this->entry($user, $yupi->id, 2, 8000),
                $this->entry($user, $susu->id, 1, 6500),
            ],
        ]);

        $response->assertOk()->assertJson(['saved' => 2, 'duplicate' => 0, 'rejected' => []]);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'total' => 16000]);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'total' => 6500]);
        $this->assertDatabaseHas('transaction_items', ['name' => 'Yupi', 'qty' => 2, 'subtotal' => 16000]);
        $this->assertNotNull(Transaction::first()->client_uuid);
    }

    public function test_resending_the_same_uuid_does_not_duplicate_the_transaction(): void
    {
        $user = $this->user();
        $item = Item::where('name', 'Yupi')->firstOrFail();
        $entry = $this->entry($user, $item->id);

        $this->actingAs($user)->postJson('/belanja/offline', ['entries' => [$entry]])
            ->assertOk()->assertJson(['saved' => 1, 'duplicate' => 0]);

        $this->actingAs($user)->postJson('/belanja/offline', ['entries' => [$entry]])
            ->assertOk()->assertJson(['saved' => 0, 'duplicate' => 1]);

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_entry_with_removed_item_is_rejected(): void
    {
        $user = $this->user();
        $entry = $this->entry($user, 999999);

        $this->actingAs($user)->postJson('/belanja/offline', ['entries' => [$entry]])
            ->assertOk()
            ->assertJson(['saved' => 0, 'duplicate' => 0])
            ->assertJsonPath('rejected.0.uuid', $entry['uuid']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_entries_are_required(): void
    {
        $user = $this->user();

        $this->actingAs($user)->postJson('/belanja/offline', ['entries' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entries');
    }

    public function test_shop_form_saves_normally_and_answers_json(): void
    {
        $user = $this->user();
        $item = Item::where('name', 'Yupi')->firstOrFail();

        $this->actingAs($user)->postJson('/belanja', [
            'shopped_on' => '2026-12-04',
            'user_id' => $user->id,
            'lines' => [$item->id => ['qty' => 2, 'price' => 8000]],
        ])->assertOk()->assertJson(['ok' => true, 'redirect' => route('riwayat')]);

        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'total' => 16000]);
    }
}
