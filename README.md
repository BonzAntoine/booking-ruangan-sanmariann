# Booking Ruangan SanMariAnn

**Sistem Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo** (Laravel 13 + Tailwind CSS + MySQL).

---

## Mengapa Sistem Ini Hadir?

Sistem ini dibangun untuk menjawab tantangan pengelolaan fasilitas gereja secara manual—seperti pemesanan yang tersebar di berbagai percakapan WhatsApp atau buku catatan, risiko jadwal bentrok, miskomunikasi perlengkapan (*sound system*, proyektor, kursi), serta hilangnya arsip kegiatan saat pergantian pengurus.

### 1. Kemudahan Administratif (Efisien, Transparan, & Tertib)
- **Transparansi Ketersediaan Ruangan:** Seluruh pengurus (`BGKP`, `DPP`, `Kategorial`, `Komunitas`, `Lingkungan`, `Seksi`, `Wilayah`) dapat langsung melihat slot ruangan yang kosong maupun yang sudah terpakai melalui **Kalender Bulanan & Timeline 24 Jam (WIB)**.
- **Anti-Bentrok Otomatis:** Sistem menolak secara otomatis jika ada pengajuan di ruangan, tanggal, dan jam yang bertabrakan, termasuk perlindungan *race condition* (`Cache::lock` + transaksi database) untuk pengajuan bersamaan.
- **Alur Kerja Sekretariat Terpusat:** Verifikasi akun pendaftar baru, persetujuan (*Approve*), penyesuaian ruangan/jam di tengah rangkaian kegiatan, hingga penolakan dengan alasan dilakukan dalam satu tempat—lengkap dengan notifikasi **In-App**, **Email**, tombol cepat **WhatsApp**, serta sinkronisasi *real-time* ke **Google Calendar Paroki**.
- **Menjaga Tata Tertib Paroki:** Kebijakan batas waktu pengajuan reguler (**H-14** / **H+14** yang dapat di-*toggle* Admin) mencegah pemesanan mendadak atau penguncian ruangan sepihak, sementara jadwal berulang/jangka panjang tetap terakomodasi lewat **Pemesanan Kustom** setelah ada surat persetujuan **Kepala Paroki**.

### 2. Pastoral Berbasis Data (Konkret & Terukur)
- **Rekap Data Giat Pastoral Siap Lapor:** Fitur **Export Rekap Excel (`.xls`)** dapat disaring per **Tahun**, **Status**, **Ruangan**, dan **Kategori** untuk penyusunan laporan DPP/BGKP.
- **Dasar Pengambilan Keputusan Fasilitas & Anggaran:** Data pemakaian ruangan dan kebutuhan perlengkapan membantu BGKP mengevaluasi ruangan yang paling padat maupun kebutuhan pengadaan/pemeliharaan inventaris secara objektif.
- **Memetakan Dinamika Umat & Komunitas:** Data kategori dan seksi/sub-seksi memperlihatkan ritme kegiatan lingkungan, wilayah, seksi, dan kategorial sepanjang tahun.
- **Arsip Digital Berkelanjutan:** Seluruh riwayat persetujuan, perubahan jadwal, dan pembatalan tersimpan rapi dalam *audit log* dan siap dikembangkan lebih lanjut menuju modul **Kronik Paroki**.

---

## Fitur Utama
- **Multi-Level Role:** `admin`, `sekretariat`, dan `user`.
- **Autentikasi & Keamanan:** *Self-register* dengan auto-verifikasi email untuk domain `@sanmariann.org` (*signed URL* 24 jam) serta verifikasi Admin/Sekretariat untuk email lainnya, validasi No. WA prefix `08`, login dengan username/email, *rate limiting* (`throttle:5,1`), Lupa Password (Email & tombol WA Sekretariat), manajemen user (termasuk hapus user khusus Admin), serta halaman **Profil Saya & Ganti Password**.
- **Master Ruangan:** Pengelolaan daftar ruangan, lokasi, fasilitas, status (*Aktif* / *Maintenance* / *Nonaktif*), serta proteksi hapus ruangan yang sudah memiliki riwayat pemesanan.
- **Kalender & Pemesanan:** Kalender bulanan + timeline 24 jam WIB, pemesanan reguler multi-ruangan, pemesanan kustom (*single*, *multi-day*, *recurring*, *blokir ruangan*, pembatalan rangkaian `batch_id`).
- **Approval, Notifikasi & Google Calendar:** Antrean approval, sesuaikan ruangan/jam + audit log, notifikasi In-App & Email Bahasa Indonesia, tombol cepat WA, tombol `+ Google Calendar` untuk umat, serta sinkronisasi *real-time* via **Google Calendar API (Service Account)**.

---

## Setup Lokal & Pengujian
1. Salin `.env.example` menjadi `.env`, sesuaikan konfigurasi database MySQL & SMTP, lalu jalankan:
   ```bash
   composer install
   npm install && npm run build
   php artisan key:generate
   php artisan migrate --seed
   ```
2. Untuk mengisi skenario demo presentasi:
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```
3. Jalankan test suite:
   ```bash
   php artisan test
   ```

## Integrasi Google Calendar (Level 3 — Real-Time)
1. Buat *Service Account* di Google Cloud Console dengan **Google Calendar API** aktif dan unduh file JSON ke `storage/app/private/google-calendar.json`.
2. Bagikan (*Share*) Google Calendar Paroki ke `client_email` Service Account dengan izin **Make changes to events**.
3. Set `GOOGLE_CALENDAR_ENABLED=true` di `.env` dan isi **Google Calendar ID** di `.env` atau Dashboard Admin.

---

## Flowchart Alur Sistem

```mermaid
flowchart TD
    Start(["Pengguna Mengakses Sistem"]) --> HasAcc{"Sudah Punya Akun Aktif?"}

    HasAcc -- "Belum" --> Reg["Halaman Register (Isi Data, No. WA 08..., Kategori, Seksi/Sub-seksi)"]
    Reg --> EmailDomain{"Email @sanmariann.org?"}
    EmailDomain -- "Ya" --> SelfVerify["Kirim Tautan Verifikasi Signed URL (24 Jam)"]
    SelfVerify -- "Klik Tautan" --> AccAct["Status: Active + Email Terverifikasi"]
    EmailDomain -- "Tidak" --> RegSave["Akun Tersimpan (Status: Pending) + Kirim Email Konfirmasi"]
    RegSave --> Verify["Verifikasi oleh Admin / Sekretariat"]
    Verify -- "Ditolak" --> AccRej["Status: Rejected + Email Alasan Penolakan"]
    Verify -- "Disetujui" --> AccAct
    AccAct --> Login

    HasAcc -- "Sudah" --> Login["Login (Username / Email + Rate Limit 5x/menit)"]
    Login -- "Lupa Password" --> Forgot["Reset via Email (Username & Email Readonly) atau WA Sekretariat"]
    Forgot --> Login
    Login -- "Berhasil (Active)" --> Dash["Dashboard & Kalender Bulanan + Timeline 24 Jam WIB"]

    Dash --> RoleCheck{"Role Pengguna?"}

    RoleCheck -- "User / Semua Role" --> RegBook["Form Pemesanan Reguler (Multi-Ruangan, Jam 24 Jam, Perlengkapan)"]
    RegBook --> CheckWindow{"Lolos Batas Waktu (Toggle Admin: Min H-14 / Max H+14)?"}
    CheckWindow -- "Tidak" --> ErrWindow["Ditolak Form (Hubungi Sekretariat / Surat Kepala Paroki)"]
    CheckWindow -- "Ya" --> LockCheck["Atomic Lock + Cek Strict Anti-Bentrok (Pending & Approved)"]
    LockCheck -- "Bentrok" --> ErrConflict["Tolak Pengajuan + Info Jadwal Bentrok"]
    LockCheck -- "Kosong" --> SavePending["Simpan Status: Pending + Catat Audit Log"]
    SavePending --> Queue["Masuk Antrean Approval Sekretariat / Admin"]

    RoleCheck -- "Sekretariat / Admin" --> CustomBook["Pemesanan Kustom (1 Hari / Multi-Hari / Berulang / Blokir Ruangan)"]
    CustomBook --> LockCustom["Atomic Lock + Cek Anti-Bentrok Semua Tanggal"]
    LockCustom -- "Ada Bentrok" --> ErrCustom["Batalkan Semua & Tampilkan Tanggal Bentrok"]
    LockCustom -- "Aman" --> SaveCustom["Simpan Status: Approved (1 Kode Booking + batch_id)"]
    SaveCustom --> GCalSync["Sync Real-Time ke Google Calendar Paroki"]

    Queue --> ApproveAct{"Keputusan Sekretariat / Admin"}
    ApproveAct -- "Tolak + Alasan" --> StatusRej["Status: Rejected + Audit Log + Notif In-App/Email/WA"]
    ApproveAct -- "Setujui / Sesuaikan Ruangan-Jam" --> LockAdj["Atomic Lock + Cek Bentrok Ulang"]
    LockAdj -- "Aman" --> StatusApp["Status: Approved + Audit Log + Notif In-App/Email/WA"]
    StatusApp --> GCalSync

    StatusApp --> CancelCheck{"Ada Pembatalan?"}
    GCalSync --> CancelCheck
    CancelCheck -- "User (Max H-1) / Sekretariat (Satuan / Batalkan Rangkaian)" --> DoCancel["Status: Cancelled + Audit Log + Hapus Event Google Calendar"]
    CancelCheck -- "Terlaksana" --> Export["Export Rekap Data Giat Pastoral ke Excel (.xls) per Tahun/Status/Ruangan/Kategori"]
```
