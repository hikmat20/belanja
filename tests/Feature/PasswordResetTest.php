<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithQuestion(string $answer = 'nama ibu'): User
    {
        return User::create([
            'name' => 'Suami',
            'username' => 'suami',
            'password' => 'belanja123',
            'security_question' => 'Nama panggilan ibu kandung?',
            'security_answer' => $answer,
        ]);
    }

    public function test_guest_can_open_the_forgot_password_form(): void
    {
        $this->get('/lupa-sandi')
            ->assertOk()
            ->assertSee('Lupa Kata Sandi')
            ->assertSee('Nama pengguna');
    }

    public function test_unknown_username_is_rejected(): void
    {
        $this->post('/lupa-sandi', ['username' => 'tidak-ada'])
            ->assertSessionHasErrors(['username' => 'Nama pengguna tidak ditemukan.']);

        $this->assertNull(session('reset_user_id'));
    }

    public function test_user_without_a_security_question_gets_a_helpful_message(): void
    {
        User::create(['name' => 'Suami', 'username' => 'suami', 'password' => 'belanja123']);

        $this->post('/lupa-sandi', ['username' => 'suami'])
            ->assertSessionHasErrors('username');

        $this->assertStringContainsString('belum mengatur pertanyaan rahasia', session('errors')->first('username'));
    }

    public function test_dashboard_reminds_users_without_a_security_question(): void
    {
        $user = User::create(['name' => 'Suami', 'username' => 'suami', 'password' => 'belanja123']);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Pertanyaan rahasia belum diatur');
    }

    public function test_dashboard_hides_the_reminder_when_a_question_is_set(): void
    {
        $this->actingAs($this->userWithQuestion())->get('/')
            ->assertOk()
            ->assertDontSee('Pertanyaan rahasia belum diatur');
    }

    public function test_username_step_shows_the_security_question(): void
    {
        $this->userWithQuestion();

        $this->post('/lupa-sandi', ['username' => 'SUAMI'])
            ->assertRedirect('/lupa-sandi/verifikasi');

        $this->get('/lupa-sandi/verifikasi')
            ->assertOk()
            ->assertSee('Nama panggilan ibu kandung?')
            ->assertSee('@suami');
    }

    public function test_verification_page_requires_a_recognised_username_first(): void
    {
        $this->get('/lupa-sandi/verifikasi')
            ->assertRedirect('/lupa-sandi')
            ->assertSessionHasErrors('username');
    }

    public function test_wrong_answer_keeps_the_old_password(): void
    {
        $user = $this->userWithQuestion();

        $this->withSession(['reset_user_id' => $user->id])
            ->post('/lupa-sandi/verifikasi', [
                'answer' => 'nama ayah',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])->assertSessionHasErrors('answer');

        $this->assertTrue(Hash::check('belanja123', $user->fresh()->password));
    }

    public function test_correct_answer_resets_the_password_and_allows_login(): void
    {
        $user = $this->userWithQuestion();

        $this->withSession(['reset_user_id' => $user->id])
            ->post('/lupa-sandi/verifikasi', [
                'answer' => '  NAMA IBU ',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHas('ok')
            ->assertSessionMissing('reset_user_id');

        $this->assertTrue(Hash::check('sandi-baru-123', $user->fresh()->password));

        $this->post('/login', ['username' => 'suami', 'password' => 'sandi-baru-123'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_new_password_must_be_long_enough_and_confirmed(): void
    {
        $user = $this->userWithQuestion();

        $this->withSession(['reset_user_id' => $user->id])
            ->post('/lupa-sandi/verifikasi', [
                'answer' => 'nama ibu',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('belanja123', $user->fresh()->password));
    }

    public function test_login_page_links_to_the_forgot_password_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('/lupa-sandi');
    }
}
