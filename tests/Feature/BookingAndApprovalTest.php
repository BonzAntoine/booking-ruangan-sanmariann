<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_multi_room_booking_and_strict_conflict_prevents_overlap(): void
    {
        $user1 = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $user2 = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);

        $roomA = Room::query()->create(['code' => 'A', 'name' => 'Ruang A', 'status' => Room::STATUS_ACTIVE]);
        $roomB = Room::query()->create(['code' => 'B', 'name' => 'Ruang B', 'status' => Room::STATUS_ACTIVE]);

        $date = now()->addDays(16)->toDateString();

        // User 1 books Room A + B (pending)
        $this->actingAs($user1)->post('/bookings', [
            'room_ids' => [$roomA->id, $roomB->id],
            'booking_date' => $date,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'event_name' => 'Rapat DPP',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP Pleno',
            'contact_name' => 'Pak Anton',
            'contact_wa' => '081234567890',
            'equipment' => ['Sound System'],
        ])->assertRedirect('/bookings/my');

        $this->assertDatabaseHas('bookings', [
            'event_name' => 'Rapat DPP',
            'status' => Booking::STATUS_PENDING,
        ]);

        // User 2 tries to book Room A overlapping 10:00-12:00 -> blocked even though User 1 is still Pending
        $this->actingAs($user2)->from('/bookings/create')->post('/bookings', [
            'room_ids' => [$roomA->id],
            'booking_date' => $date,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'event_name' => 'Latihan Koor',
            'kategori' => 'Lingkungan',
            'nama_unit' => 'St. Petrus',
            'contact_name' => 'Ibu Maria',
            'contact_wa' => '081234567891',
        ])->assertRedirect('/bookings/create')
            ->assertSessionHasErrors('booking_date');
    }

    public function test_sekretariat_can_create_recurring_custom_booking_and_adjust_approval(): void
    {
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);

        $roomA = Room::query()->create(['code' => 'A', 'name' => 'Ruang A', 'status' => Room::STATUS_ACTIVE]);
        $roomB = Room::query()->create(['code' => 'B', 'name' => 'Ruang B', 'status' => Room::STATUS_ACTIVE]);

        // Regular user cannot access custom booking or approvals
        $this->actingAs($user)->get('/bookings/custom/create')->assertForbidden();
        $this->actingAs($user)->get('/approvals')->assertForbidden();

        // Sekretariat creates weekly recurring booking for 3 weeks
        $startDate = now()->addDays(5)->toDateString();
        $untilDate = now()->addDays(19)->toDateString();

        $this->actingAs($sekretariat)->post('/bookings/custom', [
            'custom_mode' => 'recurring',
            'room_ids' => [$roomA->id],
            'booking_date' => $startDate,
            'recurrence_pattern' => 'weekly',
            'recurrence_until' => $untilDate,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'event_name' => 'Latihan Koor Rutin',
            'kategori' => 'Seksi',
            'nama_unit' => 'Seksi Liturgi',
            'contact_name' => 'Sekretariat',
            'contact_wa' => '081234567891',
        ])->assertRedirect();

        $recurringCodes = Booking::query()
            ->where('event_name', 'Latihan Koor Rutin')
            ->where('status', Booking::STATUS_APPROVED)
            ->pluck('booking_code');

        $this->assertCount(3, $recurringCodes);
        $this->assertCount(1, $recurringCodes->unique());

        // User submits pending booking on Room A
        $pendingDate = now()->addDays(16)->toDateString();
        $this->actingAs($user)->post('/bookings', [
            'room_ids' => [$roomA->id],
            'booking_date' => $pendingDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'event_name' => 'Pertemuan OMK',
            'kategori' => 'Kategorial',
            'nama_unit' => 'OMK Paroki',
            'contact_name' => 'Ketua OMK',
            'contact_wa' => '081234567892',
        ])->assertRedirect('/bookings/my');

        $booking = Booking::query()->where('event_name', 'Pertemuan OMK')->firstOrFail();

        // Sekretariat adjusts room from A to B and approves
        $this->actingAs($sekretariat)->post("/approvals/{$booking->id}/adjust", [
            'room_ids' => [$roomB->id],
            'booking_date' => $pendingDate,
            'start_time' => '08:30',
            'end_time' => '10:30',
            'adjustment_note' => 'Dipindah ke Ruang B',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_APPROVED, $booking->status);
        $this->assertTrue($booking->rooms->contains('id', $roomB->id));
        $this->assertDatabaseHas('booking_logs', [
            'booking_id' => $booking->id,
            'action' => 'adjusted',
        ]);
        $this->assertEquals(1, $user->notifications()->count());
    }

    public function test_user_can_cancel_approved_booking_only_up_to_h_minus_1(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Ruang A', 'status' => Room::STATUS_ACTIVE]);

        $todayBooking = Booking::query()->create([
            'booking_code' => 'BK-TODAY-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Acara Hari Ini',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'status' => Booking::STATUS_APPROVED,
        ]);
        $todayBooking->rooms()->attach($room->id);

        // Same-day approved booking cannot be cancelled by user
        $this->actingAs($user)->post("/bookings/{$todayBooking->id}/cancel")
            ->assertSessionHasErrors('booking');

        // Future approved booking (H-1+) can be cancelled by user
        $futureBooking = Booking::query()->create([
            'booking_code' => 'BK-FUT-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Acara Besok',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'status' => Booking::STATUS_APPROVED,
        ]);
        $futureBooking->rooms()->attach($room->id);

        $this->actingAs($user)->post("/bookings/{$futureBooking->id}/cancel")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('bookings', [
            'id' => $futureBooking->id,
            'status' => Booking::STATUS_CANCELLED,
        ]);
    }

    public function test_regular_booking_requires_at_least_14_days_ahead(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Ruang A', 'status' => Room::STATUS_ACTIVE]);

        // 13 days ahead -> rejected (less than H-14)
        $this->actingAs($user)->from('/bookings/create')->post('/bookings', [
            'room_ids' => [$room->id],
            'booking_date' => now()->addDays(13)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'event_name' => 'Acara Mendadak',
            'nama_unit' => 'OMK Paroki',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
        ])->assertRedirect('/bookings/create')
            ->assertSessionHasErrors('booking_date');

        // 14 days ahead -> allowed
        $this->actingAs($user)->post('/bookings', [
            'room_ids' => [$room->id],
            'booking_date' => now()->addDays(14)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'event_name' => 'Acara H-14',
            'nama_unit' => 'OMK Paroki',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
        ])->assertRedirect('/bookings/my');

        $this->assertDatabaseHas('bookings', ['event_name' => 'Acara H-14']);
    }

    public function test_admin_can_toggle_booking_window_mode_between_min_14_and_max_14(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Ruang A', 'status' => Room::STATUS_ACTIVE]);

        // Non-admin cannot toggle
        $this->actingAs($user)->post('/settings/booking-window', ['mode' => 'max_14'])->assertForbidden();

        // Admin switches to max_14
        $this->actingAs($admin)->post('/settings/booking-window', ['mode' => 'max_14'])
            ->assertRedirect();

        // In max_14 mode: +3 days is allowed, +15 days is rejected
        $this->actingAs($user)->from('/bookings/create')->post('/bookings', [
            'room_ids' => [$room->id],
            'booking_date' => now()->addDays(15)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'event_name' => 'Terlalu Jauh',
            'nama_unit' => 'OMK Paroki',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
        ])->assertRedirect('/bookings/create')->assertSessionHasErrors('booking_date');

        $this->actingAs($user)->post('/bookings', [
            'room_ids' => [$room->id],
            'booking_date' => now()->addDays(3)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'event_name' => 'Acara Dalam 14 Hari',
            'nama_unit' => 'OMK Paroki',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
        ])->assertRedirect('/bookings/my');

        $this->assertDatabaseHas('bookings', ['event_name' => 'Acara Dalam 14 Hari']);
    }

    public function test_only_admin_and_sekretariat_can_export_yearly_excel(): void
    {
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Aula Maria', 'status' => Room::STATUS_ACTIVE]);

        $thisYear = (int) now()->year;
        $nextYear = $thisYear + 1;

        $b1 = Booking::query()->create([
            'booking_code' => 'BK-EXP-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Giat Pastoral Tahun Ini',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP Inti',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => Booking::STATUS_APPROVED,
        ]);
        $b1->rooms()->attach($room->id);

        $b2 = Booking::query()->create([
            'booking_code' => 'BK-EXP-2',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Giat Tahun Depan',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP Inti',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => now()->addYear()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => Booking::STATUS_APPROVED,
        ]);
        $b2->rooms()->attach($room->id);

        $this->actingAs($user)->get("/approvals/export?year={$thisYear}")->assertForbidden();

        $response = $this->actingAs($sekretariat)->get("/approvals/export?year={$thisYear}&export_status=approved&sort=asc");
        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $response->assertSee('Giat Pastoral Tahun Ini');
        $response->assertDontSee('Giat Tahun Depan');

        $nextResponse = $this->actingAs($sekretariat)->get("/approvals/export?year={$nextYear}&export_status=approved&sort=asc");
        $nextResponse->assertOk();
        $nextResponse->assertSee('Giat Tahun Depan');
    }

    public function test_sekretariat_can_cancel_entire_recurring_batch_and_admin_can_set_wa(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => User::STATUS_ACTIVE]);
        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Aula Maria', 'status' => Room::STATUS_ACTIVE]);

        // Create 3 recurring bookings
        $this->actingAs($sekretariat)->post('/bookings/custom', [
            'custom_mode' => 'recurring',
            'room_ids' => [$room->id],
            'booking_date' => now()->addDays(15)->toDateString(),
            'recurrence_pattern' => 'weekly',
            'recurrence_until' => now()->addDays(29)->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'event_name' => 'Koor Rangkaian',
            'kategori' => 'Seksi',
            'nama_unit' => 'Liturgi',
            'contact_name' => 'Sekretariat',
            'contact_wa' => '081234567891',
        ])->assertRedirect();

        $batchId = Booking::query()->where('event_name', 'Koor Rangkaian')->value('batch_id');
        $this->assertNotNull($batchId);

        $this->actingAs($sekretariat)->post("/bookings/batch/{$batchId}/cancel")
            ->assertSessionHas('status');

        $this->assertEquals(
            3,
            Booking::query()->where('batch_id', $batchId)->where('status', Booking::STATUS_CANCELLED)->count()
        );

        // Admin updates Secretariat WA and Forgot Password displays it
        $this->actingAs($admin)->post('/settings/secretariat-wa', [
            'secretariat_wa' => '081999888777',
        ])->assertSessionHas('status');

        $this->post('/logout');
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('081999888777')
            ->assertSee('https://wa.me/6281999888777');
    }

    public function test_google_calendar_syncs_on_approve_adjust_and_cancel(): void
    {
        $credPath = storage_path('app/private/test-google-calendar.json');
        @mkdir(dirname($credPath), 0777, true);
        file_put_contents($credPath, json_encode([
            'client_email' => 'test-sa@example.iam.gserviceaccount.com',
            'private_key' => 'dummy-pem',
        ]));

        Cache::put('google_calendar_access_token', 'fake-token', 3000);

        config([
            'services.google_calendar.enabled' => true,
            'services.google_calendar.calendar_id' => 'paroki@group.calendar.google.com',
            'services.google_calendar.credentials_path' => $credPath,
        ]);

        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/*/events' => Http::response(['id' => 'gcal-evt-123'], 200),
            'https://www.googleapis.com/calendar/v3/calendars/*/events/gcal-evt-123' => Http::response(['id' => 'gcal-evt-123'], 200),
        ]);

        $sekretariat = User::factory()->create(['role' => User::ROLE_SEKRETARIAT, 'status' => User::STATUS_ACTIVE]);
        $user = User::factory()->create(['role' => User::ROLE_USER, 'status' => User::STATUS_ACTIVE]);
        $room = Room::query()->create(['code' => 'A', 'name' => 'Aula Maria', 'status' => Room::STATUS_ACTIVE]);

        $booking = Booking::query()->create([
            'booking_code' => 'BK-GCAL-1',
            'user_id' => $user->id,
            'created_by' => $user->id,
            'event_name' => 'Rapat Paroki GCal',
            'kategori' => 'DPP',
            'nama_unit' => 'DPP',
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => now()->addDays(16)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => Booking::STATUS_PENDING,
        ]);
        $booking->rooms()->attach($room->id);

        // Approve -> creates event and stores google_event_id
        $this->actingAs($sekretariat)->post("/approvals/{$booking->id}/approve")->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_APPROVED,
            'google_event_id' => 'gcal-evt-123',
        ]);

        // Cancel -> deletes event and clears google_event_id
        $this->actingAs($sekretariat)->post("/bookings/{$booking->id}/cancel")->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CANCELLED,
            'google_event_id' => null,
        ]);

        @unlink($credPath);
    }
}
