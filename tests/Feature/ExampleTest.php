<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_user_can_login_and_open_dashboard(): void
    {
        User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);

        $this->post('/login', ['username' => 'istri', 'password' => 'belanja123'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Selamat Belanja');
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::create(['name' => 'Istri', 'username' => 'istri', 'password' => 'belanja123']);

        $this->post('/login', ['username' => 'istri', 'password' => 'salah'])->assertSessionHasErrors('username');
    }
}
