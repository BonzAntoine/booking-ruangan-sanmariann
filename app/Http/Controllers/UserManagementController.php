<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\UserAccountNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $kategori = $request->string('kategori')->toString();
        $search = trim($request->string('q')->toString());

        $query = User::query()->latest();

        if (in_array($status, [User::STATUS_PENDING, User::STATUS_ACTIVE, User::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }

        if ($kategori !== '' && in_array($kategori, User::KATEGORI_LIST, true)) {
            $query->where('kategori', $kategori);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nama_unit', 'like', "%{$search}%")
                    ->orWhere('no_wa', 'like', "%{$search}%");
            });
        }

        $counts = [
            'all' => User::query()->count(),
            'pending' => User::query()->where('status', User::STATUS_PENDING)->count(),
            'active' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
            'rejected' => User::query()->where('status', User::STATUS_REJECTED)->count(),
        ];

        return view('users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'counts' => $counts,
            'currentStatus' => $status,
            'currentKategori' => $kategori,
            'search' => $search,
            'kategoriList' => User::KATEGORI_LIST,
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $role = $user->role ?: User::ROLE_USER;

        if ($request->user()->isAdmin() && $request->filled('role')) {
            $validated = $request->validate([
                'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_SEKRETARIAT, User::ROLE_ADMIN])],
            ]);
            $role = $validated['role'];
        }

        $user->update([
            'status' => User::STATUS_ACTIVE,
            'role' => $role,
            'rejection_reason' => null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        try {
            $user->notify(new UserAccountNotification(
                'Akun Anda Telah Disetujui',
                'Akun Anda telah diverifikasi dan diaktifkan oleh Admin/Sekretariat Paroki. Anda sekarang dapat masuk dan mengajukan pemesanan ruangan.',
                'Masuk Sekarang',
                route('login')
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', "Akun {$user->name} ({$user->username}) berhasil disetujui sebagai {$role}.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menolak akun Anda sendiri.']);
        }

        if (! $request->user()->isAdmin() && $user->role !== User::ROLE_USER) {
            abort(403, 'Sekretariat tidak dapat menolak akun Admin atau Sekretariat.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update([
            'status' => User::STATUS_REJECTED,
            'rejection_reason' => $validated['rejection_reason'] ?: 'Pendaftaran ditolak oleh ' . $request->user()->name . '.',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        try {
            $user->notify(new UserAccountNotification(
                'Pendaftaran Akun Ditolak',
                'Mohon maaf, pendaftaran akun Anda belum dapat disetujui. Alasan: ' . $user->rejection_reason
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', "Akun {$user->name} ({$user->username}) telah ditolak.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah role pengguna.');
        }

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_SEKRETARIAT, User::ROLE_ADMIN])],
        ]);

        $user->update(['role' => $validated['role']]);

        return back()->with('status', "Role {$user->name} berhasil diubah menjadi {$validated['role']}.");
    }

    public function edit(Request $request, User $user): View
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengedit profil pengguna.');
        }

        return view('users.edit', [
            'editedUser' => $user,
            'kategoriList' => User::KATEGORI_LIST,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengedit profil pengguna.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'kategori' => ['required', 'string', Rule::in(User::KATEGORI_LIST)],
            'nama_unit' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_SEKRETARIAT, User::ROLE_ADMIN])],
            'status' => ['required', Rule::in([User::STATUS_PENDING, User::STATUS_ACTIVE, User::STATUS_REJECTED])],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'no_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan terdiri dari 10–15 digit angka.',
            'nama_unit.required' => 'Nama unit/keterangan wajib diisi.',
        ]);

        if ($user->id === $request->user()->id) {
            $validated['role'] = $user->role;
            $validated['status'] = $user->status;
        }

        $user->update([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'no_wa' => trim($validated['no_wa']),
            'kategori' => $validated['kategori'],
            'nama_unit' => trim($validated['nama_unit']),
            'role' => $validated['role'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', "Profil {$user->name} ({$user->username}) berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin() && $user->role !== User::ROLE_USER) {
            abort(403, 'Sekretariat hanya dapat mereset password akun User biasa.');
        }

        $validated = $request->validate([
            'new_password' => ['required', 'string', Password::min(8)],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return back()->with('status', "Password untuk {$user->name} ({$user->username}) berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menghapus pengguna.');
        }

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $name = $user->name;
        $username = $user->username;

        $user->notifications()->delete();
        $user->delete();

        return back()->with('status', "Akun {$name} ({$username}) berhasil dihapus.");
    }
}
