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

        $this->seedSingleBooking('BK-DEMO-A1', $umatPetrus, $umatPetrus, [$rMaria->id], today()->toDateString(), '19:00:00', '21:00:00', 'Rapat Koordinasi Seksi Liturgi', 'Seksi', 'Seksi Liturgi', Booking::STATUS_APPROVED, Booking::TYPE_REGULAR, ['Sound System', 'LCD Proyektor & Layar'], $sekretariat, 'Pertemuan rutin bulanan.');
        $this->seedSingleBooking('BK-DEMO-A2', $umatOmk, $umatOmk, [$rOmk->id], now()->addDays(15)->toDateString(), '18:00:00', '20:00:00', 'Pendalaman Kitab Suci OMK', 'Kategorial', 'OMK Paroki', Booking::STATUS_APPROVED, Booking::TYPE_REGULAR, ['Mikrofon Wireless'], $sekretariat, 'Slot ini disetujui — bisa dipakai untuk demo anti-bentrok.');
        $this->seedSingleBooking('BK-DEMO-P1', $umatPetrus, $umatPetrus, [$aula->id], now()->addDays(15)->toDateString(), '09:00:00', '12:00:00', 'Rapat Persiapan Perayaan Lingkungan', 'Lingkungan', 'Lingkungan St. Petrus', Booking::STATUS_PENDING, Booking::TYPE_REGULAR, ['Sound System', 'Kursi Tambahan', 'Meja Tambahan'], null, 'Mohon izin pemakaian aula untuk rapat panitia.');
        $this->seedSingleBooking('BK-DEMO-P2', $umatOmk, $umatOmk, [$rMaria->id, $rYosef->id], now()->addDays(16)->toDateString(), '14:00:00', '17:00:00', 'Pembinaan Lektor & Pemazmur (Multi-Ruangan)', 'Seksi', 'Seksi Liturgi', Booking::STATUS_PENDING, Booking::TYPE_REGULAR, ['Sound System', 'Mikrofon Wireless', 'LCD Proyektor & Layar'], null, 'Menggunakan 2 ruangan untuk kelas teori dan praktik.');
        $this->seedSingleBooking('BK-DEMO-P3', $umatOmk, $umatOmk, [$aula->id], now()->addDays(17)->toDateString(), '15:00:00', '18:00:00', 'Latihan Drama Komunitas (Siap Demo Tolak)', 'Komunitas', 'Komunitas Teater OMK', Booking::STATUS_PENDING, Booking::TYPE_REGULAR, ['Sound System'], null, 'Contoh pengajuan untuk demo penolakan.');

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

        $this->seedSingleBooking('BK-DEMO-BLK', $admin, $admin, [$aula->id], now()->addDays(21)->toDateString(), '07:00:00', '16:00:00', 'Blokir Ruangan — Persiapan Hari Besar Paroki', 'Sekretariat', 'Sekretariat Paroki', Booking::STATUS_APPROVED, Booking::TYPE_BLOCK, [], $admin, 'Aula ditutup sementara untuk persiapan dekorasi.');
        $this->seedSingleBooking('BK-DEMO-X1', $umatPetrus, $umatPetrus, [$rYosef->id], now()->addDays(22)->toDateString(), '18:00:00', '20:00:00', 'Pertemuan Wilayah (Dibatalkan)', 'Wilayah', 'Wilayah Timur', Booking::STATUS_CANCELLED, Booking::TYPE_REGULAR, ['Kursi Tambahan'], null, 'Acara dijadwal ulang ke minggu berikutnya.', null, 'Perubahan agenda pengurus wilayah.');
        $this->seedSingleBooking('BK-DEMO-R1', $umatOmk, $umatOmk, [$rMaria->id], now()->addDays(23)->toDateString(), '10:00:00', '12:00:00', 'Rapat Panitia Bazaar (Ditolak)', 'Kategorial', 'OMK Paroki', Booking::STATUS_REJECTED, Booking::TYPE_REGULAR, ['Meja Tambahan'], $sekretariat, null, 'Ruangan diprioritaskan untuk pertemuan DPP inti.');
    }

    private function seedSingleBooking(string $code, User $user, User $creator, array $rooms, string $date, string $start, string $end, string $event, string $kategori, string $unit, string $status, string $type, array $equipment, ?User $approver = null, ?string $notes = null, ?string $rejectionReason = null, ?string $cancellationReason = null): void
    {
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
