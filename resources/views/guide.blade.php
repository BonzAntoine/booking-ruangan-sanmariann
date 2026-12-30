@extends(auth()->check() ? 'layouts.app' : 'layouts.auth')

@section('title', 'Panduan Sistem')
@section('card_width', 'sm:max-w-3xl')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Panduan Singkat Sistem Pemesanan Ruangan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Paroki Santa Maria Annuntiata Sidoarjo (SanMariAnn)</p>
            </div>
            @guest
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('login') }}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-sky-900 hover:bg-sky-800 px-3.5 py-2 text-xs font-semibold text-white">
                        Daftar Akun
                    </a>
                </div>
            @else
                <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 self-start">
                    &larr; Kembali ke Dashboard
                </a>
            @endguest
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                <h3 class="text-sm font-bold text-sky-900">1. Pendaftaran &amp; Aktivasi Akun</h3>
                <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside">
                    <li>Klik <strong>Daftar di sini</strong> pada halaman login, isi lengkap data diri, No. WhatsApp wajib diawali <code class="font-semibold">08</code>, Kategori, dan Seksi/Sub-seksi.</li>
                    <li><strong>Email <code class="font-semibold">@sanmariann.org</code>:</strong> sistem langsung mengirim tautan verifikasi (berlaku 24 jam) ke email Anda. Klik tombol di email untuk langsung aktif. Jika belum masuk/kedaluwarsa, gunakan menu <em>Kirim Ulang Tautan Verifikasi</em> di halaman login.</li>
                    <li><strong>Email lainnya (Gmail, dll.):</strong> akun menunggu verifikasi manual oleh Admin atau Sekretariat Paroki.</li>
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                <h3 class="text-sm font-bold text-sky-900">2. Cek Ketersediaan Ruangan (Kalender)</h3>
                <p class="text-xs text-slate-600">Buka menu <strong>Kalender</strong> dan klik tanggal yang diinginkan untuk melihat Timeline 24 Jam (WIB):</p>
                <ul class="text-xs text-slate-600 space-y-1 list-disc list-inside">
                    <li><span class="font-semibold text-slate-800">Putih / Kosong:</span> Ruangan tersedia dan dapat diajukan.</li>
                    <li><span class="font-semibold text-emerald-700">Hijau (Disetujui):</span> Sudah resmi dipakai.</li>
                    <li><span class="font-semibold text-amber-700">Kuning (Menunggu Approval):</span> Sedang diproses Sekretariat (tidak dapat diajukan ganda).</li>
                    <li><span class="font-semibold text-rose-700">Merah (Blokir / Maintenance):</span> Ditutup sementara oleh Sekretariat.</li>
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                <h3 class="text-sm font-bold text-sky-900">3. Mengajukan Pemesanan &amp; Ketentuan</h3>
                <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside">
                    <li>Pilih 1 atau beberapa ruangan, tanggal, jam (WIB), nama acara, penanggung jawab, serta kebutuhan perlengkapan.</li>
                    <li>Perhatikan kotak <strong>Ketentuan Pemesanan (aturan H-14)</strong> di bagian atas form.</li>
                    <li>Untuk kegiatan berulang / jangka panjang (misal 6 bulan atau 1 tahun), wajib mengirimkan surat permohonan ke <strong>Kepala Paroki</strong> terlebih dahulu melalui Sekretariat.</li>
                    <li>Pembatalan mandiri pada jadwal yang sudah disetujui dapat dilakukan maksimal <strong>H-1</strong> sebelum acara.</li>
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                <h3 class="text-sm font-bold text-sky-900">4. Notifikasi, Google Calendar, &amp; Bantuan</h3>
                <ul class="text-xs text-slate-600 space-y-1.5 list-disc list-inside">
                    <li>Setiap persetujuan, penyesuaian ruangan/jam, atau penolakan akan dikirim melalui <strong>Notifikasi In-App</strong> (ikon lonceng) dan <strong>Email</strong>.</li>
                    <li>Pada pemesanan yang sudah <strong>Disetujui</strong>, klik tombol <strong>+ Google Calendar</strong> untuk menyimpannya ke kalender HP Anda.</li>
                    <li>Jika lupa password, gunakan fitur <strong>Lupa Password</strong> via email atau klik tombol <strong>Hubungi Sekretariat via WhatsApp</strong>.</li>
                </ul>
            </div>
        </div>

        @auth
            @if (auth()->user()->canApprove())
                <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 space-y-2">
                    <h3 class="text-sm font-bold text-sky-900">Catatan Khusus Sekretariat &amp; Admin</h3>
                    <ul class="text-xs text-sky-900/90 space-y-1 list-disc list-inside">
                        <li>Gunakan <strong>+ Pemesanan Kustom</strong> untuk jadwal 1 hari, multi-hari, berulang, atau blokir ruangan (otomatis <em>Disetujui</em>).</li>
                        <li>Di menu <strong>Approval</strong>, gunakan <strong>Sesuaikan Ruangan / Jam &amp; Setujui</strong> jika ada perubahan ruangan di tengah rangkaian, dan <strong>Export Excel</strong> untuk rekap data giat pastoral tahunan DPP/BGKP.</li>
                    </ul>
                </div>
            @endif
        @endauth
    </div>
@endsection
