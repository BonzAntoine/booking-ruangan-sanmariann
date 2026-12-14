<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== User::STATUS_ACTIVE) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->status === User::STATUS_PENDING
                ? 'Akun Anda masih menunggu verifikasi dari Admin atau Sekretariat Paroki.'
                : 'Akun Anda tidak aktif atau pendaftaran ditolak.';

            return redirect()->route('login')->withErrors(['login' => $message]);
        }

        return $next($request);
    }
}
