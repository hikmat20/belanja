<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $name = 'Suami', string $username = 'suami'): User
    {
        return User::create(['name' => $name, 'username' => $username, 'password' => 'belanja123']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/pengaturan')->assertRedirect('/login');
    }

    public function test_settings_page_lists_the_family_users(): void
    {
        $suami = $this->user();
        $this->user('Istri', 'istri');

        $this->actingAs($suami)->get('/pengaturan')
            ->assertOk()
            ->assertSee('Kelola pengguna')
            ->assertSee('istri');
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/profil', [
            'name' => 'Suami Baru',
            'username' => 'suami-baru',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Suami Baru',
            'username' => 'suami-baru',
        ]);
    }

    public function test_profile_username_must_be_unique(): void
    {
        $suami = $this->user();
        $this->user('Istri', 'istri');

        $this->actingAs($suami)->put('/pengaturan/profil', [
            'name' => 'Suami',
            'username' => 'istri',
        ])->assertSessionHasErrors('username');
    }

    public function test_user_can_change_password_with_the_correct_current_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/sandi', [
            'current_password' => 'belanja123',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('sandi-baru-123', $user->fresh()->password));
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/sandi', [
            'current_password' => 'salah',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('belanja123', $user->fresh()->password));
    }

    public function test_new_password_must_be_at_least_eight_characters_and_confirmed(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/sandi', [
            'current_password' => 'belanja123',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('belanja123', $user->fresh()->password));
    }

    public function test_user_can_set_a_security_question_and_the_answer_is_hashed(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/keamanan', [
            'security_question' => 'Nama panggilan ibu kandung?',
            'security_answer' => 'Nama Ibu',
        ])->assertRedirect()->assertSessionHas('ok');

        $fresh = $user->fresh();
        $this->assertSame('Nama panggilan ibu kandung?', $fresh->security_question);
        $this->assertTrue(Hash::check('nama ibu', $fresh->security_answer));
        $this->assertNotSame('Nama Ibu', $fresh->security_answer);
    }

    public function test_security_question_fields_are_required(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put('/pengaturan/keamanan', [
            'security_question' => '',
            'security_answer' => '',
        ])->assertSessionHasErrors(['security_question', 'security_answer']);
    }

    public function test_user_can_create_reset_and_delete_another_user(): void
    {
        $owner = $this->user();

        $this->actingAs($owner)->post('/pengaturan/pengguna', [
            'name' => 'Anak',
            'username' => 'anak',
            'password' => 'sandi-anak-123',
            'password_confirmation' => 'sandi-anak-123',
        ])->assertRedirect();

        $anak = User::where('username', 'anak')->firstOrFail();
        $this->assertTrue(Hash::check('sandi-anak-123', $anak->password));

        $this->actingAs($owner)->put('/pengaturan/pengguna/'.$anak->id, [
            'name' => 'Anak Pertama',
            'username' => 'anak-pertama',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $anak->id, 'name' => 'Anak Pertama', 'username' => 'anak-pertama']);

        $this->actingAs($owner)->patch('/pengaturan/pengguna/'.$anak->id.'/sandi', [
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('sandi-baru-456', $anak->fresh()->password));

        $this->actingAs($owner)->delete('/pengaturan/pengguna/'.$anak->id)->assertRedirect();
        $this->assertModelMissing($anak);
    }

    public function test_user_cannot_delete_their_own_account(): void
    {
        $user = $this->user();

        $this->actingAs($user)->delete('/pengaturan/pengguna/'.$user->id)
            ->assertRedirect()
            ->assertSessionHas('warn');

        $this->assertModelExists($user);
    }

    public function test_user_with_transactions_cannot_be_deleted(): void
    {
        $owner = $this->user();
        $istri = $this->user('Istri', 'istri');

        Transaction::create([
            'user_id' => $istri->id,
            'shopped_on' => '2026-12-01',
            'total' => 25000,
        ]);

        $this->actingAs($owner)->delete('/pengaturan/pengguna/'.$istri->id)
            ->assertRedirect()
            ->assertSessionHas('warn');

        $this->assertModelExists($istri);
    }

    public function test_login_page_does_not_expose_demo_credentials(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('belanja123')
            ->assertDontSee('Akun demo');
    }
}
