# Panduan Operasional Sistem (Khusus Admin & Sekretariat)
**Paroki Santa Maria Annuntiata Sidoarjo (SanMariAnn)**

Website: **https://booking.sanmariann.org**

---

## 1. Tugas Harian Sekretariat & Admin

### A. Verifikasi Akun Pendaftar Baru (Menu `User`)
- Angka *badge* kuning pada menu **User** menandakan jumlah pendaftar baru (`Pending`). *(Catatan: pendaftar yang memakai email resmi `@sanmariann.org` dapat langsung memverifikasi akunnya sendiri melalui tautan email tanpa perlu antre verifikasi manual.)*
- **Menyetujui:** Klik **Setujui** untuk mengaktifkan akun (khusus **Admin** dapat memilih role `User`, `Sekretariat`, atau `Admin` sebelum klik Setujui). Sistem otomatis mengirim email ke pendaftar bahwa akun sudah aktif.
- **Menolak:** Klik **Tolak**, isi **alasan penolakan**, lalu konfirmasi. Alasan tersebut otomatis dikirim ke email pendaftar.
- **Bantu Reset Password User:** Jika ada umat/pengurus lupa password, klik **Reset Password** pada baris user tersebut, masukkan password baru (min. 8 karakter), lalu infokan lewat tombol **Chat WA**.
- *(Khusus Admin)* Klik **Edit Profil** untuk mengubah data lengkap user, gunakan dropdown **Ubah Role** pada user aktif, atau klik **Hapus** untuk menghapus akun user lain (tidak berlaku untuk akun sendiri).

### B. Memproses Antrean Pemesanan (Menu `Approval`)
- Angka *badge* kuning pada menu **Approval** menandakan jumlah pengajuan ruangan yang menunggu persetujuan.
- Periksa detail pengajuan (Tanggal, Jam, Ruangan, Seksi/Sub-seksi, Penanggung Jawab, No. WA, Perlengkapan, & Catatan).
- Pilihan tindakan:
  1. **Setujui:** Mengubah status menjadi `Disetujui`, mengirim notifikasi **In-App + Email** ke pemohon, dan otomatis membuat jadwal di **Google Calendar Paroki** (jika aktif).
  2. **Sesuaikan Ruangan / Jam & Setujui:** Gunakan jika ruangan perlu dipindahkan atau jam perlu digeser sebelum disetujui. Sistem tetap mengecek anti-bentrok dan mencatat perubahannya di **Riwayat Perubahan**.
  3. **Tolak:** Wajib mengisi **alasan penolakan** agar pemohon mendapat penjelasan yang jelas via In-App & Email.
  4. **Kirim Info via WA:** Membuka WhatsApp dengan pesan template otomatis berisi kode booking, ruangan, tanggal/jam, dan status terbaru.

---

## 2. Pemesanan Kustom (`+ Pemesanan Kustom`)
Fitur khusus **Sekretariat & Admin** untuk menginputkan jadwal yang langsung berstatus **`Disetujui`** (tanpa antre) dan otomatis masuk **Google Calendar Paroki**:

- **1 Hari / Atas Nama Pihak Lain:** Input jadwal atas nama Romo, Panitia, atau pihak luar tanpa harus membuat akun baru.
- **Multi-Hari Berturut-turut:** Untuk acara beruntun (misal Retret/Rekoleksi 3 hari).
- **Jadwal Berulang (*Recurring*):** Untuk jadwal rutin harian/mingguan/bulanan (setelah ada surat persetujuan Kepala Paroki).
- **Blokir Ruangan:** Untuk menutup slot ruangan saat hari besar paroki atau perbaikan (*maintenance*).

> **Tips Mengelola Rangkaian Jadwal:**
> - Semua tanggal dalam satu rangkaian memiliki **1 Kode Booking yang sama**.
> - Jika di tengah rangkaian hanya ada **1 hari tertentu yang pindah ruangan/jam**, klik **Sesuaikan Ruangan / Jam & Setujui** pada kartu tanggal tersebut di menu **Approval** (tanggal lain dalam rangkaian tidak ikut berubah).
> - Jika seluruh rangkaian dibatalkan, klik **Batalkan Rangkaian** pada salah satu kartu rangkaian tersebut — seluruh jadwal di rangkaian itu akan dibatalkan dan dihapus dari Google Calendar.

---

## 3. Master Ruangan (Menu `Ruangan`)
- Tambah ruangan baru (**+ Tambah Ruangan**), edit nama/lokasi/fasilitas, atau ubah status menjadi:
  - **Aktif:** Bisa dipesan oleh user.
  - **Maintenance:** Muncul label *Maintenance* di Kalender dan tidak bisa dipilih di form pemesanan reguler.
  - **Nonaktif:** Disembunyikan dari pemesanan baru.
- Ruangan yang sudah pernah dipakai di riwayat pemesanan **tidak dapat dihapus** demi menjaga keutuhan arsip rekap; cukup ubah statusnya menjadi **Nonaktif**.

---

## 4. Rekap Data Giat Pastoral (Export Excel)
1. Buka menu **Approval**.
2. Pada panel **Export Rekap Data Giat Pastoral (Excel)**, pilih filter yang diinginkan:
   - **Tahun** (misal `Tahun 2026`)
   - **Status** (default: `Disetujui` untuk giat yang terlaksana)
   - **Ruangan** (semua atau ruangan tertentu)
   - **Kategori** (`BGKP`, `DPP`, `Kategorial`, `Komunitas`, `Lingkungan`, `Seksi`, `Wilayah`, `Sekretariat`)
   - **Urutan** (*Terlama → Terbaru* untuk rekap kronologis)
3. Klik **Download Excel** untuk mengunduh file `.xls` siap pakai untuk laporan DPP/BGKP.

---

## 5. Pengaturan Sistem (Khusus Admin di `Dashboard`)
Pada panel **Pengaturan Batas Waktu Pemesanan Reguler** di Dashboard Admin:
1. **Toggle Batas Waktu Pemesanan Reguler:**
   - **Minimal H-14:** User biasa hanya bisa memesan minimal 14 hari sebelum acara (mencegah pesan mendadak).
   - **Maksimal H+14:** User biasa hanya bisa memesan dari hari ini hingga maksimal 14 hari ke depan.
2. **No. WhatsApp Bantuan Sekretariat:** Isi nomor WA (`08...`) yang akan dituju saat user mengklik tombol bantuan di halaman **Lupa Password**.
3. **Integrasi Google Calendar Paroki:** Isi **Google Calendar ID** (`...@group.calendar.google.com`) dan pastikan file kredensial *Service Account* sudah terpasang di `storage/app/private/google-calendar.json` serta `GOOGLE_CALENDAR_ENABLED=true` di `.env`.
