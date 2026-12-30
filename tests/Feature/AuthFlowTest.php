<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\UserAccountNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

    public function test_sanmariann_email_receives_verification_link_and_activates_account_without_admin(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Pelayan Paroki',
            'username' => 'pelayan_paroki',
            'email' => 'pelayan@sanmariann.org',
            'no_wa' => '081234567890',
            'kategori' => 'Seksi',
            'nama_unit' => 'Komsos',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $user = User::query()->where('email', 'pelayan@sanmariann.org')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $user->status);
        $this->assertNull($user->email_verified_at);

        $verificationUrl = null;
        Notification::assertSentTo($user, UserAccountNotification::class, function (UserAccountNotification $notification) use (&$verificationUrl): bool {
            $verificationUrl = $notification->actionUrl;

            return $notification->actionUrl !== null && str_contains($notification->actionUrl, '/verify-email/');
        });

        // Cannot login before clicking the verification link
        $this->from('/login')->post('/login', [
            'login' => 'pelayan@sanmariann.org',
            'password' => 'rahasia123',
        ])->assertRedirect('/login')
            ->assertSessionHas('pending_warning');
        $this->assertGuest();

        // Clicking the signed verification link activates the account
        $this->get($verificationUrl)
            ->assertRedirect('/login')
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertSame(User::STATUS_ACTIVE, $user->status);
        $this->assertNotNull($user->email_verified_at);

        // User can now log in immediately
        $this->post('/login', [
            'login' => 'pelayan@sanmariann.org',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_sanmariann_verification_rejects_invalid_signature(): void
    {
        $user = User::factory()->create([
            'email' => 'tamper@sanmariann.org',
            'status' => User::STATUS_PENDING,
            'email_verified_at' => null,
        ]);

        $this->get('/verify-email/' . $user->id . '/' . sha1($user->email) . '?signature=invalid')
            ->assertForbidden();

        $this->assertSame(User::STATUS_PENDING, $user->fresh()->status);
    }

    public function test_footer_displays_app_version_on_auth_and_app_pages(): void
    {
        $version = 'v' . config('app.version');

        $this->get('/login')->assertOk()->assertSee($version);
        $this->get('/register')->assertOk()->assertSee($version);

        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($version);
    }

    public function test_pending_sanmariann_user_can_resend_verification_link_and_non_sanmariann_is_rejected(): void
    {
        Notification::fake();

        $pending = User::factory()->create([
            'email' => 'ulang@sanmariann.org',
            'status' => User::STATUS_PENDING,
        ]);

        $this->from('/login')->post('/verify-email/resend', [
            'resend_email' => 'ulang@sanmariann.org',
        ])->assertRedirect('/login')
            ->assertSessionHas('status');

        Notification::assertSentTo($pending, UserAccountNotification::class, function (UserAccountNotification $notification): bool {
            return $notification->actionUrl !== null && str_contains($notification->actionUrl, '/verify-email/');
        });

        $this->from('/login')->post('/verify-email/resend', [
            'resend_email' => 'biasa@gmail.com',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('resend_email');
    }

    public function test_guide_page_renders_for_guests_and_authenticated_users(): void
    {
        $this->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan Singkat Sistem Pemesanan Ruangan')
            ->assertDontSee('Catatan Khusus Sekretariat & Admin');

        $sekretariat = User::factory()->create([
            'role' => User::ROLE_SEKRETARIAT,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($sekretariat)->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan Singkat Sistem Pemesanan Ruangan')
            ->assertSee('Catatan Khusus Sekretariat');
    }
}
