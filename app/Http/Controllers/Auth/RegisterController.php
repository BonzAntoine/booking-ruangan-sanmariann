<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UserAccountNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
