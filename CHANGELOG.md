# Changelog

Semua perubahan penting pada **Sistem Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo (SanMariAnn)** dicatat pada dokumen ini.

---

## [v1.6.0] - 2026-12-22
### Ditambahkan
- **Kirim Ulang Tautan Verifikasi `@sanmariann.org`:** Form *Kirim Ulang Tautan Verifikasi* di halaman `/login` (`POST /verify-email/resend`, *rate limit* 5/menit) bagi pengguna `@sanmariann.org` yang belum mengklik tautan verifikasi atau tautannya kedaluwarsa.
- **Halaman Panduan Sistem (`/panduan`):** Halaman panduan ringkas di dalam aplikasi (`resources/views/guide.blade.php`) yang dapat diakses publik maupun user terautentikasi melalui tautan **Panduan Sistem** di footer seluruh halaman.

---

## [v1.5.0] - 2026-12-16
### Ditambahkan
- **Dashboard Statistik Pemakaian Ruangan (BGKP / DPP):** Panel statistik khusus `admin` & `sekretariat` di Dashboard (`DashboardController::buildPastoralStats`, `resources/views/dashboard.blade.php`) yang menampilkan KPI tahunan (Giat Disetujui, Total Jam Terpakai, Rasio Persetujuan, Ditolak/Dibatalkan), grafik ruangan paling sering dipakai, kategori/seksi paling aktif, tren bulanan (Jan–Des), filter tahun (`stat_year`), serta tombol pintas **Export Excel**.

---

## [v1.4.0] - 2026-12-16
### Ditambahkan
- **Verifikasi Email Otomatis `@sanmariann.org`:** Pendaftar dengan email `@sanmariann.org` langsung menerima tautan verifikasi (*signed URL*, berlaku 24 jam) via email dan akun aktif otomatis setelah diklik tanpa menunggu verifikasi manual Sekretariat (`RegisterController::verifyEmail`, `User::isSanmariannEmail`).
- **Hapus User (Khusus Admin):** Tombol **Hapus** beserta route `DELETE /users/{user}` khusus role `admin` (dengan proteksi agar Admin tidak dapat menghapus akunnya sendiri dan penolakan `403` bagi role lain).
- **Footer & Versi Aplikasi:** Menampilkan footer beserta versi aplikasi (`config('app.version')`) di seluruh halaman publik (`layouts/auth.blade.php`) maupun halaman terautentikasi (`layouts/app.blade.php`).

### Diubah
- **Tata Letak Tombol Aksi User:** Perapihan tombol aksi (`Setujui`, `Ubah Role`, `Edit Profil`, `Tolak`, `Reset Password`, dan `Hapus`) pada tabel Manajemen Pengguna (`resources/views/users/index.blade.php`).
- **Pengingat Login `@sanmariann.org`:** Pesan peringatan login khusus bagi akun `@sanmariann.org` yang belum mengklik tautan verifikasi email.
- **Dokumentasi:** Pembaruan `README.md`, `USER_GUIDE.md`, `docs/PANDUAN_USER.md`, dan `docs/PANDUAN_ADMIN_SEKRETARIAT.md`.

---

## [v1.3.0] - 2026-12-15
### Ditambahkan
- **Dokumentasi & Panduan Lengkap:** Penambahan `USER_GUIDE.md`, `docs/PANDUAN_USER.md` (khusus umat/pengurus), dan `docs/PANDUAN_ADMIN_SEKRETARIAT.md`.
- **Flowchart & Latar Belakang Sistem:** Pembaruan `README.md` dengan penjelasan tujuan sistem (kemudahan administratif & pastoral berbasis data) serta diagram alur Mermaid.
- **Dukungan Deployment `git pull`:** Penyertaan aset terkompilasi `public/build` ke repositori agar server shared hosting dapat langsung menarik pembaruan tanpa `npm run build`.

---

## [v1.2.0] - 2026-12-15
### Ditambahkan
- **Integrasi Google Calendar Paroki (Real-Time):** Penambahan `GoogleCalendarService`, kolom `google_event_id`, sinkronisasi otomatis saat booking `Approved`/disesuaikan/dibatalkan/ditolak, serta pengaturan **Google Calendar ID** di Dashboard Admin.
- **Tombol `+ Google Calendar` Pribadi:** Tombol tambah jadwal ke Google Calendar pribadi pada daftar pemesanan user.

### Diubah
- **Zona Waktu & Format Email:** Penetapan timezone default `Asia/Jakarta` (WIB) serta penyeragaman prefix subjek email menjadi `[Paroki SanMariAnn]`.

---

## [v1.1.0] - 2026-12-15
### Ditambahkan
- **Pemesanan Kustom & Rangkaian Jadwal:** Fitur input jadwal khusus untuk Sekretariat & Admin (*1 hari*, *multi-hari*, *berulang*, dan *blokir ruangan*) dengan 1 Kode Booking & `batch_id`, penyesuaian jadwal per tanggal di tengah rangkaian, serta **Batalkan Rangkaian**.
- **Export Rekap Data Giat Pastoral:** Fitur unduh rekap kegiatan dalam format Excel (`.xls`) dengan filter Tahun, Status, Ruangan, Kategori, dan urutan tanggal.
- **Pengaturan Dinamis Admin:** Toggle batas waktu pemesanan reguler (**Minimal H-14** / **Maksimal H+14**) dan pengaturan nomor WhatsApp bantuan Sekretariat di Dashboard Admin.
- **Manajemen User & Keamanan:** Fitur **Edit Profil User** oleh Admin, *rate limiting* (`throttle:5,1`) pada endpoint `POST /login`, `POST /register`, dan `POST /forgot-password`.

### Diubah
- **Master Ruangan & Terminologi:** Pembukaan akses **Master Ruangan** untuk role `sekretariat` serta penyesuaian label unit menjadi **Seksi / Sub-seksi**.
- **Reset Password:** Kolom `Username` dan `Email` pada halaman reset password dibuat *read-only*.

---

## [v1.0.0] - 2026-12-15
### Ditambahkan
- **Rilis Awal Sistem Booking Ruangan Paroki SanMariAnn** berbasis Laravel 13, Tailwind CSS, dan MySQL.
- **Autentikasi & RBAC:** *Self-register* dengan validasi WhatsApp prefix `08` dan 8 kategori paroki, verifikasi akun oleh Admin/Sekretariat, login via username/email, lupa password via email & WhatsApp Sekretariat, serta profil mandiri.
- **Kalender & Pemesanan Reguler:** Kalender bulanan interaktif dengan timeline 24 jam (WIB), pemesanan multi-ruangan, serta perlindungan anti-bentrok dan *race condition* (`Cache::lock` + `lockForUpdate()`).
- **Approval, Notifikasi, & Pengujian:** Antrean approval Sekretariat/Admin, audit log (`booking_logs`), notifikasi In-App & Email Bahasa Indonesia, tombol info WhatsApp, `DemoSeeder`, serta test suite PHPUnit.
