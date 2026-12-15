<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_correctly(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Username atau Email');

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk();

        foreach (User::KATEGORI_LIST as $kategori) {
            $registerResponse->assertSee($kategori);
        }

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Lupa Password');
    }

    public function test_user_can_self_register_and_defaults_to_pending_user(): void
    {
        $response = $this->post('/register', [
            'name' => 'Yosef Pratama',
            'username' => 'yosef_petrus',
            'email' => 'yosef@example.com',
            'no_wa' => '081234567899',
            'kategori' => 'Lingkungan',
            'nama_unit' => 'St. Petrus',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'username' => 'yosef_petrus',
            'email' => 'yosef@example.com',
            'no_wa' => '081234567899',
            'kategori' => 'Lingkungan',
            'nama_unit' => 'St. Petrus',
            'role' => User::ROLE_USER,
            'status' => User::STATUS_PENDING,
        ]);
    }

    public function test_register_rejects_whatsapp_without_08_prefix(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Budi Santoso',
            'username' => 'budi_s',
            'email' => 'budi@example.com',
            'no_wa' => '628123456789',
            'kategori' => 'Seksi',
            'nama_unit' => 'Liturgi',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('no_wa');
    }

    public function test_pending_and_rejected_users_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'pending_user',
            'email' => 'pending@example.com',
            'status' => User::STATUS_PENDING,
            'password' => 'rahasia123',
        ]);

        $this->from('/login')->post('/login', [
            'login' => 'pending_user',
            'password' => 'rahasia123',
        ])->assertRedirect('/login')
            ->assertSessionHas('pending_warning');

        $this->assertGuest();

        User::factory()->create([
            'username' => 'rejected_user',
            'email' => 'rejected@example.com',
            'status' => User::STATUS_REJECTED,
            'rejection_reason' => 'Data unit tidak sesuai.',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')->post('/login', [
            'login' => 'rejected@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_active_user_can_login_with_username_or_email_and_logout(): void
    {
        $user = User::factory()->create([
            'username' => 'aktif_omk',
            'email' => 'aktif@example.com',
            'status' => User::STATUS_ACTIVE,
            'role' => User::ROLE_USER,
            'password' => 'rahasia123',
        ]);

        // Login with username
        $this->post('/login', [
            'login' => 'aktif_omk',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // Login with email
        $this->post('/login', [
            'login' => 'aktif@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_password_page_shows_readonly_username_and_email(): void
    {
        $user = User::factory()->create([
            'username' => 'yosef_reset',
            'email' => 'yosef.reset@example.com',
        ]);

        $this->get('/reset-password/dummy-token?email=' . urlencode($user->email))
            ->assertOk()
            ->assertSee('yosef_reset')
            ->assertSee('yosef.reset@example.com')
            ->assertSee('readonly', false);
    }

    public function test_login_is_rate_limited_after_5_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login' => 'nonexistent_user',
                'password' => 'wrongpass',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'login' => 'nonexistent_user',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }
}
