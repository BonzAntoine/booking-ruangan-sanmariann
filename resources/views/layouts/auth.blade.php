<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col justify-center py-8 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-6">
        <div class="mx-auto h-14 w-14 rounded-2xl bg-sky-900 text-amber-300 flex items-center justify-center shadow-md mb-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m-5-13h10M5 21h14a2 2 0 002-2v-7a2 2 0 00-2-2h-2V7a5 5 0 00-10 0v3H5a2 2 0 00-2 2v7a2 2 0 002 2z" />
            </svg>
        </div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">
            Paroki Santa Maria Annuntiata
        </h1>
        <p class="text-sm text-slate-600">
            Sistem Pemesanan Ruangan • Sidoarjo
        </p>
    </div>

    <div class="sm:mx-auto sm:w-full @yield('card_width', 'sm:max-w-md')">
        <div class="bg-white py-7 px-6 shadow-sm ring-1 ring-slate-200 rounded-2xl sm:px-8">
            @yield('content')
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Paroki Santa Maria Annuntiata Sidoarjo &bull; <span class="font-semibold text-slate-600">v{{ config('app.version') }}</span> &bull; <a href="{{ route('guide') }}" class="font-medium text-sky-800 hover:text-sky-600">Panduan Sistem</a>
        </p>
    </div>

    @stack('scripts')
</body>
</html>
