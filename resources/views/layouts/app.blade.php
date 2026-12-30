<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Paroki Santa Maria Annuntiata Sidoarjo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col">
    @php
        $authUser = auth()->user();
        $pendingUsersBadge = $authUser?->canApprove()
            ? \App\Models\User::query()->where('status', \App\Models\User::STATUS_PENDING)->count()
            : 0;
        $pendingBookingsBadge = $authUser?->canApprove()
            ? \App\Models\Booking::query()->where('status', \App\Models\Booking::STATUS_PENDING)->count()
            : 0;
        $unreadNotifications = $authUser ? $authUser->unreadNotifications()->count() : 0;
    @endphp

    <header class="bg-sky-900 text-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-sky-800 text-amber-300 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m-5-13h10M5 21h14a2 2 0 002-2v-7a2 2 0 00-2-2h-2V7a5 5 0 00-10 0v3H5a2 2 0 00-2 2v7a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="leading-tight hidden xl:block">
                        <div class="text-sm font-bold tracking-tight">Paroki Santa Maria Annuntiata</div>
                        <div class="text-[11px] text-sky-200">Pemesanan Ruangan &bull; Sidoarjo</div>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-1">
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                        Dashboard
                    </a>

                    <a href="{{ route('calendar.index') }}"
                       class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition {{ request()->routeIs('calendar.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                        Kalender
                    </a>

                    <a href="{{ route('bookings.my') }}"
                       class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition {{ request()->routeIs('bookings.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                        Pemesanan
                    </a>

                    @if ($authUser?->canApprove())
                        <a href="{{ route('approvals.index') }}"
                           class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition inline-flex items-center gap-1.5 {{ request()->routeIs('approvals.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                            Approval
                            @if ($pendingBookingsBadge > 0)
                                <span class="rounded-full bg-amber-400 text-slate-900 px-1.5 py-0.5 text-[10px] font-bold">
                                    {{ $pendingBookingsBadge }}
                                </span>
                            @endif
                        </a>

                        <a href="{{ route('users.index') }}"
                           class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition inline-flex items-center gap-1.5 {{ request()->routeIs('users.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                            User
                            @if ($pendingUsersBadge > 0)
                                <span class="rounded-full bg-amber-400 text-slate-900 px-1.5 py-0.5 text-[10px] font-bold">
                                    {{ $pendingUsersBadge }}
                                </span>
                            @endif
                        </a>
                    @endif

                    @if ($authUser?->canApprove())
                        <a href="{{ route('rooms.index') }}"
                           class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition {{ request()->routeIs('rooms.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}">
                            Ruangan
                        </a>

                        <a href="{{ route('kategorials.index') }}"
                           class="px-3 py-2 rounded-lg text-xs lg:text-sm font-medium transition {{ request()->routeIs('kategorials.*') ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-800/60' }}\">
                            Kategorial
                        </a>
                    @endif
                </nav>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('notifications.index') }}"
                   class="relative rounded-lg p-2 text-sky-100 hover:bg-sky-800 transition"
                   title="Notifikasi">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if ($unreadNotifications > 0)
                        <span class="absolute -top-0.5 -right-0.5 rounded-full bg-amber-400 text-slate-900 px-1.5 text-[10px] font-bold">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('profile.edit') }}" class="text-right hidden sm:block hover:opacity-85 transition" title="Profil &amp; Ganti Password">
                    <div class="text-xs font-semibold leading-tight">{{ $authUser->name }}</div>
                    <div class="text-[11px] text-sky-200">
                        {{ $authUser->kategori }} &mdash; {{ $authUser->nama_unit }}
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-lg bg-sky-800 hover:bg-sky-700 px-3 py-1.5 text-xs font-semibold text-white transition cursor-pointer"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Mobile Nav --}}
        <div class="md:hidden border-t border-sky-800 px-4 py-2 flex items-center gap-2 overflow-x-auto text-xs">
            <a href="{{ route('dashboard') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Dashboard</a>
            <a href="{{ route('calendar.index') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('calendar.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Kalender</a>
            <a href="{{ route('bookings.my') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('bookings.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Pemesanan</a>
            @if ($authUser?->canApprove())
                <a href="{{ route('approvals.index') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('approvals.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">
                    Approval @if($pendingBookingsBadge > 0)({{ $pendingBookingsBadge }})@endif
                </a>
                <a href="{{ route('users.index') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('users.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">
                    User @if($pendingUsersBadge > 0)({{ $pendingUsersBadge }})@endif
                </a>
            @endif
            @if ($authUser?->canApprove())
                <a href="{{ route('rooms.index') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('rooms.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Ruangan</a>
                <a href="{{ route('kategorials.index') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('kategorials.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Kategorial</a>
            @endif
            <a href="{{ route('profile.edit') }}" class="px-2.5 py-1.5 rounded-lg whitespace-nowrap {{ request()->routeIs('profile.*') ? 'bg-sky-800 text-white' : 'text-sky-100' }}">Profil</a>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if (session('status'))
            <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} Paroki Santa Maria Annuntiata Sidoarjo</p>
            <div class="flex items-center gap-3">
                <a href="{{ route('guide') }}" class="font-medium text-sky-900 hover:text-sky-700">Panduan Sistem</a>
                <span>&bull;</span>
                <p>Sistem Pemesanan Ruangan &bull; <span class="font-semibold text-slate-700">v{{ config('app.version') }}</span></p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
