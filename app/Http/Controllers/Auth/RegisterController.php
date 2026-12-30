<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UserAccountNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegisterForm(): View
    {
        return view('auth.register', [
            'kategoriList' => User::KATEGORI_LIST,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'kategori' => ['required', 'string', Rule::in(User::KATEGORI_LIST)],
            'nama_unit' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah (_), atau tanda hubung (-).',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan terdiri dari 10–15 digit angka.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori yang dipilih tidak valid.',
            'nama_unit.required' => 'Nama unit/keterangan (misal: St. Petrus atau OMK) wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'no_wa' => trim($validated['no_wa']),
            'kategori' => $validated['kategori'],
            'nama_unit' => trim($validated['nama_unit']),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_PENDING,
            'password' => $validated['password'],
        ]);

        if (User::isSanmariannEmail($user->email)) {
            $this->sendSanmariannVerification($user);

            return redirect()
                ->route('login')
                ->with('status', 'Pendaftaran berhasil! Tautan verifikasi akun telah dikirim ke email @sanmariann.org Anda. Silakan cek kotak masuk (atau folder spam) dan klik tautan tersebut untuk langsung mengaktifkan akun.');
        }

        try {
            $user->notify(new UserAccountNotification(
                'Pendaftaran Akun Diterima',
                'Terima kasih telah mendaftar di Sistem Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo. Akun Anda saat ini berstatus Menunggu Verifikasi oleh Admin atau Sekretariat Paroki.'
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran berhasil dikirim! Akun Anda sedang menunggu verifikasi dari Admin atau Sekretariat Paroki sebelum dapat digunakan untuk login.');
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash) || ! User::isSanmariannEmail($user->email)) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if ($user->status === User::STATUS_ACTIVE) {
            return redirect()
                ->route('login')
                ->with('status', 'Akun Anda sudah aktif. Silakan login.');
        }

        if ($user->status === User::STATUS_REJECTED) {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Pendaftaran akun ini telah ditolak oleh Admin atau Sekretariat.']);
        }

        $user->forceFill([
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
            'verified_at' => now(),
            'verified_by' => null,
        ])->save();

        return redirect()
            ->route('login')
            ->with('status', 'Email @sanmariann.org berhasil diverifikasi dan akun Anda telah aktif! Silakan login.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resend_email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'resend_email.required' => 'Email wajib diisi untuk kirim ulang tautan verifikasi.',
            'resend_email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['resend_email']));

        if (! User::isSanmariannEmail($email)) {
            return back()
                ->withInput($request->only('resend_email'))
                ->withErrors(['resend_email' => 'Fitur kirim ulang verifikasi hanya berlaku untuk email @sanmariann.org.']);
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('status', 'Jika email @sanmariann.org tersebut terdaftar dan belum aktif, tautan verifikasi baru telah dikirim.');
        }

        if ($user->status === User::STATUS_ACTIVE) {
            return redirect()
                ->route('login')
                ->with('status', 'Akun dengan email tersebut sudah aktif. Silakan langsung login.');
        }

        if ($user->status === User::STATUS_REJECTED) {
            return back()
                ->withInput($request->only('resend_email'))
                ->withErrors(['resend_email' => 'Pendaftaran akun ini telah ditolak oleh Admin atau Sekretariat.']);
        }

        $this->sendSanmariannVerification($user);

        return redirect()
            ->route('login')
            ->with('status', 'Tautan verifikasi baru telah dikirim ke email @sanmariann.org Anda. Silakan cek kotak masuk (atau folder spam).');
    }

    private function sendSanmariannVerification(User $user): void
    {
        $verificationUrl = URL::temporarySignedRoute(
            'register.verify',
            now()->addHours(24),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        try {
            $user->notify(new UserAccountNotification(
                'Verifikasi Email Pendaftaran Akun',
                'Terima kasih telah mendaftar menggunakan email resmi @sanmariann.org. Klik tombol di bawah ini untuk memverifikasi email dan langsung mengaktifkan akun Anda (berlaku 24 jam).',
                'Verifikasi & Aktifkan Akun',
                $verificationUrl
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
