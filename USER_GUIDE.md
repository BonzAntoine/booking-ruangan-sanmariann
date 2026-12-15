# Dokumentasi & Panduan Pengguna (User Guide)
**Sistem Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo (SanMariAnn)**

Dokumen ini berisi panduan penggunaan untuk seluruh peran pengguna (**User / Umat**, **Sekretariat**, dan **Admin**) serta ringkasan dokumentasi teknis sistem.

---

## 1. Pembagian Role & Hak Akses

| Fitur / Akses | User Biasa | Sekretariat | Admin |
| :--- | :---: | :---: | :---: |
| Kalender Bulanan & Timeline 24 Jam | Ya | Ya | Ya |
| Ajukan Pemesanan Reguler & Edit (`Pending`) | Ya | Ya | Ya |
| Batalkan Pemesanan Sendiri (`Pending` / maks H-1 `Approved`) | Ya | Ya | Ya |
| Profil Saya & Ganti Password Mandiri | Ya | Ya | Ya |
| Verifikasi Akun Baru (`Setujui` / `Tolak`) | Tidak | Ya | Ya |
| Reset Password User Biasa | Tidak | Ya | Ya |
| Edit Profil & Ubah Role Semua User | Tidak | Tidak | Ya |
| Hapus User (selain akun sendiri) | Tidak | Tidak | Ya |
| Master Ruangan (Tambah / Edit / Nonaktif / Hapus*) | Tidak | Ya | Ya |
| Antrean Approval, Sesuaikan Ruangan/Jam, & Tolak | Tidak | Ya | Ya |
| Pemesanan Kustom (Multi-Hari / Berulang / Blokir / Batal Rangkaian) | Tidak | Ya | Ya |
| Export Rekap Data Giat Pastoral (Excel `.xls`) | Tidak | Ya | Ya |
| Toggle Aturan `Min H-14 / Max H+14`, No. WA Bantuan, & Google Calendar ID | Tidak | Tidak | Ya |

*\*Ruangan yang sudah memiliki riwayat pemesanan tidak dapat dihapus dan disarankan diubah statusnya menjadi **Nonaktif**.*

---

## 2. Panduan untuk Umat / Pengurus (`user`)

### A. Pendaftaran Akun Baru (`/register`)
1. Klik **Daftar di sini** pada halaman Login.
2. Lengkapi seluruh data:
   - **Nama Lengkap**, **Username** (unik, minimal 4 karakter), **Email** (unik).
   - **No. Telepon / WhatsApp**: wajib diawali **`08`** (10–15 digit angka).
   - **Kategori**: pilih salah satu (`BGKP`, `DPP`, `Kategorial`, `Komunitas`, `Lingkungan`, `Sekretariat`, `Seksi`, `Wilayah`).
   - **Seksi / Sub-seksi**: isi nama spesifiknya (misal: `St. Petrus`, `OMK Paroki`, `Seksi Liturgi`).
   - **Password** & **Konfirmasi Password** (minimal 8 karakter).
3. Klik **Daftar Sekarang**.
4. Aktivasi akun:
   - **Jika memakai email `@sanmariann.org`:** Sistem langsung mengirim **tautan verifikasi (*signed URL*, berlaku 24 jam)** ke email Anda. Klik tautan tersebut untuk mengaktifkan akun secara otomatis tanpa menunggu verifikasi manual Sekretariat.
   - **Jika memakai email lain:** Akun berstatus **Menunggu Verifikasi (`Pending`)** dan sistem mengirim email konfirmasi. Setelah disetujui oleh Admin/Sekretariat, Anda akan menerima email pemberitahuan dan langsung bisa login.

### B. Login & Lupa Password (`/login`, `/forgot-password`)
- Masuk menggunakan **Username atau Email** + Password.
- Demi keamanan, percobaan login dibatasi maksimal **5 kali per menit**.
- Jika lupa password, klik **Lupa password?**:
  - **Opsi 1:** Masukkan email terdaftar untuk menerima tautan reset password (pada halaman buat password baru, `Username` dan `Email` bersifat *read-only*).
  - **Opsi 2:** Klik tombol hijau **Hubungi Sekretariat via WhatsApp** untuk bantuan reset manual.

### C. Melihat Ketersediaan Ruangan (`/calendar`)
- Buka menu **Kalender** untuk melihat jadwal per bulan.
- Klik tanggal mana saja untuk melihat **Timeline 24 Jam (WIB)** per ruangan:
  - **Putih:** Slot kosong (tersedia).
  - **Hijau:** Sudah disetujui (`Approved`).
  - **Kuning:** Sedang menunggu persetujuan (`Pending`).
  - **Merah:** Diblokir untuk keperluan khusus/hari besar paroki.
- Demi privasi, No. WhatsApp pribadi pemesan lain tidak ditampilkan kepada user biasa.

### D. Mengajukan Pemesanan Reguler (`/bookings/create`)
1. Klik **+ Ajukan Pemesanan** (atau **+ Pesan di Tanggal Ini** pada timeline).
2. Pilih 1 atau beberapa ruangan aktif yang dibutuhkan.
3. Pilih **Tanggal** (`dd/mm/yyyy`), **Jam Mulai**, dan **Jam Selesai** (24 jam WIB, kelipatan 15 menit).
   - *Perhatikan kotak Ketentuan Pemesanan (aturan H-14) di bagian atas form.*
   - Sistem menolak otomatis jika slot bertabrakan dengan jadwal `Pending` maupun `Approved`.
4. Isi **Nama Acara**, **Estimasi Peserta** (opsional), **Seksi / Sub-seksi**, **Penanggung Jawab**, **No. WA PJ**, ceklis **Kebutuhan Perlengkapan**, dan **Catatan**.
5. Klik **Kirim Pengajuan**.

### E. Mengelola Pemesanan Saya (`/bookings/my`) & Profil (`/profile`)
- Di menu **Pemesanan**, Anda dapat memfilter riwayat berdasarkan status/kata kunci:
  - **Edit:** Bisa dilakukan selama status masih `Pending`.
  - **Batalkan:** Bebas saat `Pending`; jika sudah `Approved`, pembatalan mandiri maksimal **H-1** sebelum tanggal acara (hari-H harus melalui Sekretariat).
  - **+ Google Calendar:** Untuk jadwal `Approved`, klik tombol ini agar acara masuk ke Google Calendar pribadi Anda.
- Klik **Nama Anda** di pojok kanan atas navbar untuk membuka **Profil Saya** (ubah No. WA, Seksi/Sub-seksi, atau ganti password).

---

## 3. Panduan untuk Sekretariat (`sekretariat`)

### A. Verifikasi Akun Baru (`/users`)
- Angka *badge* pada menu **User** menunjukkan jumlah pendaftar baru (`Pending`).
- Klik **Setujui** untuk mengaktifkan akun, atau **Tolak** (isi alasan agar tercatat dan terkirim ke email pendaftar).
- Jika ada user lupa password, gunakan tombol **Reset Password** pada baris user tersebut.

### B. Antrean Approval (`/approvals`)
- Angka *badge* pada menu **Approval** menunjukkan pengajuan ruangan yang menunggu keputusan.
- Pada setiap pengajuan `Pending`, Sekretariat dapat:
  1. **Setujui:** Mengesahkan jadwal, mengirim notifikasi In-App & Email, serta menyinkronkan ke Google Calendar Paroki.
  2. **Sesuaikan Ruangan / Jam & Setujui:** Memindahkan ruangan atau menggeser jam sebelum menyetujui (tetap dicek anti-bentrok dan tercatat di **Riwayat Perubahan**).
  3. **Tolak:** Wajib mengisi alasan penolakan agar pemohon mendapat kejelasan lewat In-App & Email.
  4. **Kirim Info via WA:** Membuka WhatsApp dengan template pesan status booking yang siap kirim.

### C. Pemesanan Kustom (`/bookings/custom/create`)
Digunakan untuk input jadwal khusus atas izin/surat Kepala Paroki atau keperluan mendadak paroki (otomatis berstatus `Approved` dan sinkron ke Google Calendar):
- **1 Hari / Atas Nama Pihak Lain**
- **Multi-Hari Berturut-turut** (misal: retret/rekoleksi 3 hari)
- **Jadwal Berulang** (*Harian / Mingguan / Bulanan* hingga batas tanggal tertentu)
- **Blokir Ruangan** (*maintenance* / hari besar paroki)

> Seluruh tanggal dalam satu rangkaian berbagi **1 Kode Booking yang sama** dan `batch_id`. Jika ada perubahan ruangan hanya pada salah satu hari di tengah rangkaian, gunakan tombol **Sesuaikan Ruangan / Jam & Setujui** pada kartu tanggal tersebut. Untuk membatalkan seluruh rangkaian sekaligus, klik **Batalkan Rangkaian**.

### D. Export Rekap Data Giat Pastoral (`/approvals` → Panel Export Excel)
1. Pilih **Tahun**, **Status** (default: *Disetujui*), **Ruangan**, **Kategori**, dan **Urutan** (*Terlama → Terbaru* atau sebaliknya).
2. Klik **Download Excel** untuk mengunduh file `.xls` siap olah untuk laporan pastoral/DPP/BGKP.

---

## 4. Panduan Khusus Admin (`admin`)
Selain seluruh kemampuan Sekretariat, Admin memiliki hak penuh untuk:
1. **Edit Profil, Ubah Role, & Hapus User** (`/users`): Mengubah seluruh data profil user, menaikkan/menurunkan role (`user`, `sekretariat`, `admin`), serta menghapus akun user lain (Admin tidak dapat menghapus akunnya sendiri).
2. **Pengaturan Sistem di Dashboard** (`/dashboard`):
   - **Toggle Batas Waktu Pemesanan Reguler:** Memilih mode **Minimal H-14** (tidak boleh pesan mendadak `< 14 hari`) atau **Maksimal H+14** (hanya boleh pesan hingga 14 hari ke depan).
   - **No. WhatsApp Bantuan Sekretariat:** Mengatur nomor WA tujuan pada tombol bantuan di halaman Lupa Password.
   - **Integrasi Google Calendar Paroki:** Mengisi **Google Calendar ID** dan memantau status koneksi (*Aktif* / *Belum Dikonfigurasi*).

---

## 5. Dokumentasi Teknis Singkat

### Struktur Tabel Database Utama
- `users`: Data akun, `username`, `no_wa`, `kategori`, `nama_unit`, `role`, `status`, `verified_by`.
- `rooms`: Master ruangan (`code`, `name`, `location`, `facilities` JSON, `status`).
- `bookings`: Data pemesanan (`booking_code`, `batch_id`, `booking_date`, `start_time`, `end_time`, `booking_type`, `status`, `google_event_id`).
- `booking_room`: Tabel *pivot* relasi *many-to-many* antara `bookings` dan `rooms` (mendukung multi-ruangan).
- `booking_logs`: *Audit trail* setiap pembuatan, perubahan, penyesuaian, approval, penolakan, dan pembatalan.
- `notifications`: Notifikasi In-App Laravel.
- `settings`: Pengaturan *key-value* dinamis (`booking_window_mode`, `secretariat_wa`, `google_calendar_id`).

### Keamanan & Integritas
- **RBAC Middleware:** `EnsureUserHasRole` (`role:admin`, `role:admin,sekretariat`) dan `EnsureUserIsActive` (`active.user`).
- **Rate Limiting:** `throttle:5,1` pada endpoint `POST /login`, `POST /register`, dan `POST /forgot-password`.
- **Race Condition Prevention:** `BookingConflictService::withDateLocks()` memakai `Cache::lock` per tanggal dikombinasikan dengan `DB::transaction` dan `lockForUpdate()`.
- **Enkripsi & Proteksi:** Password di-hash Bcrypt (`12` rounds), proteksi CSRF di semua form, Blade auto-escape terhadap XSS, serta kredensial Google Service Account disimpan di `storage/app/private/google-calendar.json` (di luar folder publik).
