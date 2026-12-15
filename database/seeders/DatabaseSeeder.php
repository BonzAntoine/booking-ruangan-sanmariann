<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Paroki',
                'email' => 'admin@sanmariann.local',
                'no_wa' => '081234567890',
                'kategori' => 'Sekretariat',
                'nama_unit' => 'Tim IT & Admin Paroki',
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'verified_at' => now(),
                'password' => 'password123',
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'sekretariat'],
            [
                'name' => 'Sekretariat Paroki',
                'email' => 'sekretariat@sanmariann.local',
                'no_wa' => '081234567891',
                'kategori' => 'Sekretariat',
                'nama_unit' => 'Kantor Sekretariat Paroki',
                'role' => User::ROLE_SEKRETARIAT,
                'status' => User::STATUS_ACTIVE,
                'verified_at' => now(),
                'password' => 'password123',
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'umat_omk'],
            [
                'name' => 'Pengurus OMK',
                'email' => 'omk@sanmariann.local',
                'no_wa' => '081234567892',
                'kategori' => 'Kategorial',
                'nama_unit' => 'OMK Paroki',
                'role' => User::ROLE_USER,
                'status' => User::STATUS_ACTIVE,
                'verified_at' => now(),
                'password' => 'password123',
            ]
        );

        $defaultRooms = [
            [
                'code' => 'AULA',
                'name' => 'Aula Paroki Santa Maria Annuntiata',
                'location' => 'Gedung Pastoral Lantai 1',
                'facilities' => ['Sound System', 'LCD Proyektor', 'AC / Pendingin Ruangan', 'Kursi', 'Meja', 'Wi-Fi'],
                'description' => 'Ruang pertemuan besar untuk acara paroki, rapat pleno DPP/BGKP, dan seminar.',
                'status' => Room::STATUS_ACTIVE,
            ],
            [
                'code' => 'R-MARIA',
                'name' => 'Ruang Rapat Santa Maria',
                'location' => 'Gedung Pastoral Lantai 2',
                'facilities' => ['AC / Pendingin Ruangan', 'Kursi', 'Meja', 'Papan Tulis / Whiteboard', 'Wi-Fi'],
                'description' => 'Ruang rapat menengah untuk koordinasi seksi, lingkungan, dan kategorial.',
                'status' => Room::STATUS_ACTIVE,
            ],
            [
                'code' => 'R-YOSEF',
                'name' => 'Ruang Katekese Santo Yosef',
                'location' => 'Gedung Karya Pastoral Lantai 2',
                'facilities' => ['Sound System', 'LCD Proyektor', 'AC / Pendingin Ruangan', 'Kursi', 'Papan Tulis / Whiteboard'],
                'description' => 'Ruang pembinaan iman, pelajaran katekumen, dan pertemuan kelompok.',
                'status' => Room::STATUS_ACTIVE,
            ],
            [
                'code' => 'R-OMK',
                'name' => 'Ruang Kreatif OMK',
                'location' => 'Sayap Timur Lantai 1',
                'facilities' => ['AC / Pendingin Ruangan', 'Kursi', 'Meja', 'Wi-Fi'],
                'description' => 'Ruang kegiatan orang muda, latihan koor kecil, dan diskusi komunitas.',
                'status' => Room::STATUS_ACTIVE,
            ],
        ];

        foreach ($defaultRooms as $room) {
            Room::query()->updateOrCreate(['code' => $room['code']], $room);
        }
    }
}
