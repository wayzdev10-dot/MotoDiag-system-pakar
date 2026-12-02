<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
    <title>{{ isset($title) ? $title . ' — MotoDiag' : 'MotoDiag — Diagnosa, Panduan & Perawatan Motor' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full antialiased text-[#0F1A30] motodiag-dark-canvas motodiag-tech-grid flex flex-col">
    <div class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="text-center mb-6">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3.5">
                    <img
                        src="{{ asset('images/logo.jpeg') }}"
                        alt="Logo MotoDiag"
                        class="w-14 h-14 rounded-2xl object-cover shadow-[0_12px_30px_-6px_rgba(37,99,235,0.5)] ring-1 ring-white/25"
                    >
                    <div class="text-left">
                        <span class="text-2xl font-extrabold tracking-tight text-white block leading-none">
                            Moto<span class="text-[#38BDF8]">Diag</span>
                        </span>
                        <span class="text-xs text-slate-300 mt-1 block">Diagnosa &bull; Panduan &bull; Perawatan</span>
                    </div>
                </a>
            </div>

            <div class="glass-panel rounded-2xl p-6 sm:p-8">
                {{ $slot ?? '' }}
                @yield('content')
            </div>

            <div class="mt-6 rounded-xl border border-orange-400/40 bg-orange-500/15 backdrop-blur-md px-4 py-3 text-xs text-orange-100 flex items-start gap-2.5 leading-relaxed">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-orange-400 shrink-0 mt-0.5"></i>
                <span><strong class="text-orange-300">Disclaimer:</strong> {{ config('motordiag.disclaimer') }}</span>
            </div>
        </div>
    </div>
</body>
</html>
