<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $sekretariat = User::query()->where('username', 'sekretariat')->firstOrFail();
        $umatOmk = User::query()->where('username', 'umat_omk')->firstOrFail();

        $umatPetrus = User::query()->updateOrCreate(
            ['username' => 'lingkungan_petrus'],
            [
                'name' => 'Yosef Hartono',
                'email' => 'petrus@sanmariann.local',
                'no_wa' => '081234567893',
                'kategori' => 'Lingkungan',
                'nama_unit' => 'Lingkungan St. Petrus',
                'role' => User::ROLE_USER,
                'status' => User::STATUS_ACTIVE,
                'verified_by' => $sekretariat->id,
                'verified_at' => now(),
                'password' => 'password123',
            ]
        );

        // 1. Pending & Rejected Users for Account Verification Demo
        User::query()->updateOrCreate(
            ['username' => 'demo_seksi_liturgi'],
            [
                'name' => 'Maria Goretti',
                'email' => 'liturgi.demo@sanmariann.local',
                'no_wa' => '081234567894',
                'kategori' => 'Seksi',
                'nama_unit' => 'Seksi Liturgi',
                'role' => User::ROLE_USER,
                'status' => User::STATUS_PENDING,
                'password' => 'password123',
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'demo_komunitas'],
            [
                'name' => 'Andreas Wijaya',
                'email' => 'komunitas.demo@sanmariann.local',
                'no_wa' => '081234567895',
                'kategori' => 'Komunitas',
                'nama_unit' => 'Komunitas PDKK',
                'role' => User::ROLE_USER,
                'status' => User::STATUS_PENDING,
                'password' => 'password123',
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'demo_ditolak'],
            [
                'name' => 'Akun Contoh Ditolak',
                'email' => 'ditolak.demo@sanmariann.local',
                'no_wa' => '081234567896',
                'kategori' => 'Lingkungan',
                'nama_unit' => 'Lingkungan Tidak Dikenal',
                'role' => User::ROLE_USER,
                'status' => User::STATUS_REJECTED,
                'rejection_reason' => 'Nama lingkungan tidak terdaftar di data paroki.',
                'verified_by' => $sekretariat->id,
                'verified_at' => now(),
                'password' => 'password123',
            ]
        );

        // 2. Maintenance Room Demo
        Room::query()->updateOrCreate(
            ['code' => 'R-KATEKUMEN'],
            [
                'name' => 'Ruang Katekumen B',
                'location' => 'Gedung Karya Pastoral Lantai 1',
                'facilities' => ['Kursi', 'Meja', 'Papan Tulis / Whiteboard'],
                'description' => 'Sedang dalam perbaikan plafon dan instalasi listrik.',
                'status' => Room::STATUS_MAINTENANCE,
            ]
        );

        $aula = Room::query()->where('code', 'AULA')->firstOrFail();
        $rMaria = Room::query()->where('code', 'R-MARIA')->firstOrFail();
        $rYosef = Room::query()->where('code', 'R-YOSEF')->firstOrFail();
        $rOmk = Room::query()->where('code', 'R-OMK')->firstOrFail();

        // 3. Demo Bookings covering all statuses & types
        $this->seedSingleBooking(
            code: 'BK-DEMO-A1',
            user: $umatPetrus,
            creator: $umatPetrus,
            rooms: [$rMaria->id],
            date: today()->toDateString(),
            start: '19:00:00',
            end: '21:00:00',
            event: 'Rapat Koordinasi Seksi Liturgi',
            kategori: 'Seksi',
            unit: 'Seksi Liturgi',
            status: Booking::STATUS_APPROVED,
            type: Booking::TYPE_REGULAR,
            equipment: ['Sound System', 'LCD Proyektor & Layar'],
            approver: $sekretariat,
            notes: 'Pertemuan rutin bulanan.'
        );

        $this->seedSingleBooking(
            code: 'BK-DEMO-A2',
            user: $umatOmk,
            creator: $umatOmk,
            rooms: [$rOmk->id],
            date: now()->addDays(15)->toDateString(),
            start: '18:00:00',
            end: '20:00:00',
            event: 'Pendalaman Kitab Suci OMK',
            kategori: 'Kategorial',
            unit: 'OMK Paroki',
            status: Booking::STATUS_APPROVED,
            type: Booking::TYPE_REGULAR,
            equipment: ['Mikrofon Wireless'],
            approver: $sekretariat,
            notes: 'Slot ini disetujui — bisa dipakai untuk demo anti-bentrok.'
        );

        $this->seedSingleBooking(
            code: 'BK-DEMO-P1',
            user: $umatPetrus,
            creator: $umatPetrus,
            rooms: [$aula->id],
            date: now()->addDays(15)->toDateString(),
            start: '09:00:00',
            end: '12:00:00',
            event: 'Rapat Persiapan Perayaan Lingkungan',
            kategori: 'Lingkungan',
            unit: 'Lingkungan St. Petrus',
            status: Booking::STATUS_PENDING,
            type: Booking::TYPE_REGULAR,
            equipment: ['Sound System', 'Kursi Tambahan', 'Meja Tambahan'],
            notes: 'Mohon izin pemakaian aula untuk rapat panitia.'
        );

        $this->seedSingleBooking(
            code: 'BK-DEMO-P2',
            user: $umatOmk,
            creator: $umatOmk,
            rooms: [$rMaria->id, $rYosef->id],
            date: now()->addDays(16)->toDateString(),
            start: '14:00:00',
            end: '17:00:00',
            event: 'Pembinaan Lektor & Pemazmur (Multi-Ruangan)',
            kategori: 'Seksi',
            unit: 'Seksi Liturgi',
            status: Booking::STATUS_PENDING,
            type: Booking::TYPE_REGULAR,
            equipment: ['Sound System', 'Mikrofon Wireless', 'LCD Proyektor & Layar'],
            notes: 'Menggunakan 2 ruangan untuk kelas teori dan praktik.'
        );

        $this->seedSingleBooking(
            code: 'BK-DEMO-P3',
            user: $umatOmk,
            creator: $umatOmk,
            rooms: [$aula->id],
            date: now()->addDays(17)->toDateString(),
            start: '15:00:00',
            end: '18:00:00',
            event: 'Latihan Drama Komunitas (Siap Demo Tolak)',
            kategori: 'Komunitas',
            unit: 'Komunitas Teater OMK',
            status: Booking::STATUS_PENDING,
            type: Booking::TYPE_REGULAR,
            equipment: ['Sound System'],
            notes: 'Contoh pengajuan untuk demo penolakan.'
        );

        // Multi-day Custom Booking (shared booking_code & batch_id)
        if (! Booking::query()->where('booking_code', 'BK-DEMO-C1')->exists()) {
            $batchId = (string) Str::uuid();
            foreach ([18, 19, 20] as $offset) {
                $b = Booking::query()->create([
                    'booking_code' => 'BK-DEMO-C1',
                    'batch_id' => $batchId,
                    'user_id' => $sekretariat->id,
                    'created_by' => $sekretariat->id,
                    'event_name' => 'Rekoleksi Persiapan Paroki (3 Hari)',
                    'kategori' => 'DPP',
                    'nama_unit' => 'DPP & BGKP Paroki',
                    'contact_name' => $sekretariat->name,
                    'contact_wa' => $sekretariat->no_wa,
                    'booking_date' => now()->addDays($offset)->toDateString(),
                    'start_time' => '08:00:00',
                    'end_time' => '15:00:00',
                    'estimated_participants' => 120,
                    'equipment' => ['Sound System', 'LCD Proyektor & Layar', 'Kursi Tambahan'],
                    'notes' => 'Rangkaian rekoleksi 3 hari berturut-turut (surat Kepala Paroki).',
                    'booking_type' => Booking::TYPE_CUSTOM,
                    'status' => Booking::STATUS_APPROVED,
                    'approved_by' => $sekretariat->id,
                    'approved_at' => now(),
                ]);
                $b->rooms()->sync([$aula->id]);
                BookingLog::query()->create([
                    'booking_id' => $b->id,
                    'user_id' => $sekretariat->id,
                    'action' => 'approved',
                    'description' => 'Pemesanan kustom multi-hari dibuat dan langsung disetujui.',
                ]);
            }
        }

        // Room Block Demo
        $this->seedSingleBooking(
            code: 'BK-DEMO-BLK',
            user: $admin,
            creator: $admin,
            rooms: [$aula->id],
            date: now()->addDays(21)->toDateString(),
            start: '07:00:00',
            end: '16:00:00',
            event: 'Blokir Ruangan — Persiapan Hari Besar Paroki',
            kategori: 'Sekretariat',
            unit: 'Sekretariat Paroki',
            status: Booking::STATUS_APPROVED,
            type: Booking::TYPE_BLOCK,
            equipment: [],
            approver: $admin,
            notes: 'Aula ditutup sementara untuk persiapan dekorasi.'
        );

        // Cancelled & Rejected Demo
        $this->seedSingleBooking(
            code: 'BK-DEMO-X1',
            user: $umatPetrus,
            creator: $umatPetrus,
            rooms: [$rYosef->id],
            date: now()->addDays(22)->toDateString(),
            start: '18:00:00',
            end: '20:00:00',
            event: 'Pertemuan Wilayah (Dibatalkan)',
            kategori: 'Wilayah',
            unit: 'Wilayah Timur',
            status: Booking::STATUS_CANCELLED,
            type: Booking::TYPE_REGULAR,
            equipment: ['Kursi Tambahan'],
            notes: 'Acara dijadwal ulang ke minggu berikutnya.',
            cancellationReason: 'Perubahan agenda pengurus wilayah.'
        );

        $this->seedSingleBooking(
            code: 'BK-DEMO-R1',
            user: $umatOmk,
            creator: $umatOmk,
            rooms: [$rMaria->id],
            date: now()->addDays(23)->toDateString(),
            start: '10:00:00',
            end: '12:00:00',
            event: 'Rapat Panitia Bazaar (Ditolak)',
            kategori: 'Kategorial',
            unit: 'OMK Paroki',
            status: Booking::STATUS_REJECTED,
            type: Booking::TYPE_REGULAR,
            equipment: ['Meja Tambahan'],
            approver: $sekretariat,
            rejectionReason: 'Ruangan diprioritaskan untuk pertemuan DPP inti.'
        );
    }

    private function seedSingleBooking(
        string $code,
        User $user,
        User $creator,
        array $rooms,
        string $date,
        string $start,
        string $end,
        string $event,
        string $kategori,
        string $unit,
        string $status,
        string $type,
        array $equipment,
        ?User $approver = null,
        ?string $notes = null,
        ?string $rejectionReason = null,
        ?string $cancellationReason = null
    ): void {
        if (Booking::query()->where('booking_code', $code)->exists()) {
            return;
        }

        $booking = Booking::query()->create([
            'booking_code' => $code,
            'user_id' => $user->id,
            'created_by' => $creator->id,
            'event_name' => $event,
            'kategori' => $kategori,
            'nama_unit' => $unit,
            'contact_name' => $user->name,
            'contact_wa' => $user->no_wa,
            'booking_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'estimated_participants' => 40,
            'equipment' => $equipment,
            'notes' => $notes,
            'booking_type' => $type,
            'status' => $status,
            'rejection_reason' => $rejectionReason,
            'approved_by' => $approver?->id,
            'approved_at' => $approver ? now() : null,
            'cancelled_by' => $status === Booking::STATUS_CANCELLED ? $user->id : null,
            'cancelled_at' => $status === Booking::STATUS_CANCELLED ? now() : null,
            'cancellation_reason' => $cancellationReason,
        ]);

        $booking->rooms()->sync($rooms);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'user_id' => $creator->id,
            'action' => 'created',
            'description' => 'Data demo pemesanan dibuat.',
        ]);
    }
}
