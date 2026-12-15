<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginValue = trim($credentials['login']);
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::query()->where($field, $loginValue)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors([
                    'login' => 'Username/email atau password yang Anda masukkan salah.',
                ]);
        }

        if ($user->status === User::STATUS_PENDING) {
            $message = User::isSanmariannEmail($user->email)
                ? 'Akun @sanmariann.org Anda belum aktif. Silakan klik tautan verifikasi yang telah dikirim ke email Anda (cek kotak masuk atau folder spam).'
                : 'Akun Anda masih berstatus Menunggu Verifikasi oleh Admin atau Sekretariat Paroki.';

            return back()
                ->withInput($request->only('login', 'remember'))
                ->with('pending_warning', $message);
        }

        if ($user->status === User::STATUS_REJECTED) {
            $reason = $user->rejection_reason ? ' Alasan: ' . $user->rejection_reason : '';

            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors([
                    'login' => 'Pendaftaran akun Anda ditolak.' . $reason,
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar.');
    }
}
