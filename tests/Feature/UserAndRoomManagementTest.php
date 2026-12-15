<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndRoomManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_access_user_management_or_rooms(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/rooms')->assertForbidden();
    }

    public function test_sekretariat_can_approve_pending_user_and_manage_rooms(): void
    {
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $pending = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_PENDING]);

        $this->actingAs($sekretariat)->get('/users')->assertOk();
        $this->actingAs($sekretariat)->get('/rooms')->assertOk();

        $this->actingAs($sekretariat)
            ->post("/users/{$pending->id}/approve")
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $pending->id,
            'status' => User::STATUS_ACTIVE,
            'role' => User::ROLE_USER,
            'verified_by' => $sekretariat->id,
        ]);
    }

    public function test_admin_can_approve_user_with_custom_role_and_manage_rooms(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $pending = User::factory()->create([
            'role' => User::ROLE_USER,
            'status' => User::STATUS_PENDING,
            'kategori' => 'Sekretariat',
        ]);

        $this->actingAs($admin)
            ->post("/users/{$pending->id}/approve", ['role' => User::ROLE_SEKRETARIAT])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $pending->id,
            'status' => User::STATUS_ACTIVE,
            'role' => User::ROLE_SEKRETARIAT,
        ]);

        // Create room
        $this->actingAs($admin)
            ->post('/rooms', [
                'code' => 'aula-1',
                'name' => 'Aula Paroki',
                'location' => 'Gedung Pastoral',
                'facilities' => ['Sound System', 'LCD Proyektor'],
                'status' => Room::STATUS_ACTIVE,
            ])
            ->assertRedirect('/rooms');

        $room = Room::query()->where('code', 'AULA-1')->first();
        $this->assertNotNull($room);

        // Update room
        $this->actingAs($admin)
            ->put("/rooms/{$room->id}", [
                'code' => 'AULA-1',
                'name' => 'Aula Paroki Utama',
                'location' => 'Gedung Pastoral Lantai 1',
                'facilities' => ['Sound System'],
                'status' => Room::STATUS_MAINTENANCE,
            ])
            ->assertRedirect('/rooms');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => 'Aula Paroki Utama',
            'status' => Room::STATUS_MAINTENANCE,
        ]);
    }

    public function test_admin_can_edit_user_profile_and_non_admin_cannot(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $target = User::factory()->create([
            'name' => 'Nama Lama',
            'username' => 'user_lama',
            'email' => 'lama@example.com',
            'no_wa' => '081111111111',
            'kategori' => 'Lingkungan',
            'nama_unit' => 'St. Lukas',
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($sekretariat)->get("/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($sekretariat)->put("/users/{$target->id}", [])->assertForbidden();

        $this->actingAs($admin)->get("/users/{$target->id}/edit")->assertOk();

        $this->actingAs($admin)->put("/users/{$target->id}", [
            'name' => 'Nama Baru',
            'username' => 'user_baru',
            'email' => 'baru@example.com',
            'no_wa' => '082222222222',
            'kategori' => 'Kategorial',
            'nama_unit' => 'OMK Paroki',
            'role' => User::ROLE_SEKRETARIAT,
            'status' => User::STATUS_ACTIVE,
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => 'Nama Baru',
            'username' => 'user_baru',
            'email' => 'baru@example.com',
            'no_wa' => '082222222222',
            'kategori' => 'Kategorial',
            'nama_unit' => 'OMK Paroki',
            'role' => User::ROLE_SEKRETARIAT,
        ]);
    }

    public function test_room_with_bookings_cannot_be_deleted_and_user_can_update_own_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE, 'password' => 'oldpass123']);
        $room = Room::query()->create(['code' => 'R1', 'name' => 'Ruang Rapat 1', 'status' => Room::STATUS_ACTIVE]);

        $booking = Booking::query()->create([
            'booking_code' => 'BK-GUARD-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Rapat Seksi',
            'kategori' => 'Seksi',
            'nama_unit' => 'Liturgi',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => now()->addDays(15)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => Booking::STATUS_APPROVED,
        ]);
        $booking->rooms()->attach($room->id);

        $this->actingAs($admin)->delete("/rooms/{$room->id}")
            ->assertSessionHasErrors('room');
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);

        // User updates own profile & password
        $this->actingAs($user)->get('/profile')->assertOk();
        $this->actingAs($user)->put('/profile', [
            'name' => 'Nama Diubah Mandiri',
            'no_wa' => '089999999999',
            'nama_unit' => 'Seksi Liturgi',
        ])->assertSessionHas('status');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'oldpass123',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Diubah Mandiri',
            'no_wa' => '089999999999',
            'nama_unit' => 'Seksi Liturgi',
        ]);
    }

    public function test_only_admin_can_delete_user_and_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $target = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_PENDING]);

        // Sekretariat cannot delete users and does not see delete button
        $this->actingAs($sekretariat)->get('/users')
            ->assertOk()
            ->assertDontSee('route(\'users.destroy\'')
            ->assertDontSee('Hapus');

        $this->actingAs($sekretariat)->delete("/users/{$target->id}")
            ->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id]);

        // Admin cannot delete themselves
        $this->actingAs($admin)->delete("/users/{$admin->id}")
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Admin can delete another user
        $this->actingAs($admin)->delete("/users/{$target->id}")
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_bgkp_dpp_statistics_panel_visible_for_admin_and_sekretariat_only(): void
    {
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'AULA', 'name' => 'Aula Maria', 'status' => Room::STATUS_ACTIVE]);

        $booking = Booking::query()->create([
            'booking_code' => 'BK-STAT-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Rapat Pleno DPP',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP Harian',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => '2026-06-15',
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'booking_type' => Booking::TYPE_REGULAR,
            'status' => Booking::STATUS_APPROVED,
        ]);
        $booking->rooms()->attach($room->id);

        $this->actingAs($sekretariat)->get('/dashboard?stat_year=2026')
            ->assertOk()
            ->assertSee('Statistik Pemakaian Ruangan (BGKP / DPP)')
            ->assertSee('Aula Maria')
            ->assertSee('2,5 jam');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Statistik Pemakaian Ruangan (BGKP / DPP)');
    }
}
