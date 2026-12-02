<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
    <title>{{ isset($title) ? $title . ' — MotoDiag' : 'MotoDiag — Sistem Pakar Diagnosis & Perawatan Motor' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full antialiased text-[#0F1A30] motodiag-canvas" x-data="{ sidebarOpen: false, sidebarCollapsed: false }">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#2563EB] focus:text-white focus:text-sm focus:font-semibold">
        Lewati ke konten utama
    </a>
    <div class="min-h-full flex">
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#0F1A30]/60 backdrop-blur-xs lg:hidden"
            style="display: none;"
            aria-hidden="true"
        ></div>

        {{-- Deep Obsidian-Navy Glass Sidebar --}}
        <aside
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'
            ]"
            class="fixed inset-y-0 left-0 z-50 w-64 glass-sidebar text-white flex flex-col transition-all duration-200 ease-out"
            aria-label="Navigasi Utama"
        >
            {{-- Brand + Top Collapse Toggle --}}
            <div class="h-16 px-3.5 flex items-center justify-between gap-2 border-b border-white/10">
                <a href="{{ url('/') }}" class="flex items-center gap-3 overflow-hidden" :class="sidebarCollapsed ? 'mx-auto' : ''">
                    <img
                        src="{{ asset('images/logo.jpeg') }}"
                        alt="Logo MotoDiag"
                        class="w-10 h-10 rounded-xl object-cover shrink-0 shadow-md ring-1 ring-white/15"
                    >
                    <div x-show="!sidebarCollapsed" class="truncate">
                        <span class="font-extrabold tracking-tight text-base block leading-tight">
                            Moto<span class="text-[#38BDF8]">Diag</span>
                        </span>
                        <span class="text-[10px] text-slate-300 block leading-tight">Diagnosa &bull; Panduan &bull; Perawatan</span>
                    </div>
                </a>

                {{-- Desktop Collapse Button (Top of Sidebar when expanded) --}}
                <button
                    type="button"
                    x-show="!sidebarCollapsed"
                    @click="sidebarCollapsed = true"
                    class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition-colors shrink-0 cursor-pointer"
                    aria-label="Perkecil sidebar"
                    title="Perkecil Sidebar"
                >
                    <i data-lucide="panel-left-close" class="w-4 h-4"></i>
                </button>

                {{-- Mobile Close Button --}}
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-300 hover:bg-white/10"
                    aria-label="Tutup menu navigasi"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Navigation Links --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
                @php
                    $navItems = [
                        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'pattern' => 'dashboard'],
                        ['label' => 'Motor Saya', 'route' => 'motorcycles.index', 'icon' => 'bike', 'pattern' => 'motorcycles.*'],
                        ['label' => 'Diagnosis', 'route' => 'diagnoses.create', 'icon' => 'stethoscope', 'pattern' => 'diagnoses.create'],
                        ['label' => 'Riwayat Diagnosis', 'route' => 'diagnoses.index', 'icon' => 'clipboard-list', 'pattern' => 'diagnoses.index|diagnoses.show'],
                        ['label' => 'Odometer', 'route' => 'odometer-logs.index', 'icon' => 'gauge', 'pattern' => 'odometer-logs.*'],
                        ['label' => 'Penggantian Oli', 'route' => 'oil-changes.index', 'icon' => 'droplets', 'pattern' => 'oil-changes.*'],
                        ['label' => 'Riwayat Servis', 'route' => 'service-records.index', 'icon' => 'wrench', 'pattern' => 'service-records.*'],
                        ['label' => 'Reminder', 'route' => 'reminders.index', 'icon' => 'bell-ring', 'pattern' => 'reminders.*'],
                        ['label' => 'Pengeluaran', 'route' => 'expenses.index', 'icon' => 'wallet', 'pattern' => 'expenses.*'],
                    ];
                @endphp

                @foreach($navItems as $item)
                    @if(Route::has($item['route']))
                        @php $active = request()->routeIs(explode('|', $item['pattern'])); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            :class="sidebarCollapsed ? 'justify-center px-2' : 'px-3'"
                            class="flex items-center gap-3 py-2.5 rounded-xl font-medium transition-all duration-150 {{ $active ? 'nav-item-active' : 'nav-item-idle' }}"
                            title="{{ $item['label'] }}"
                        >
                            <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5 shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach

                @auth
                    @if(in_array(auth()->user()->role, ['admin', 'expert'], true) && Route::has('admin.knowledge-base.index'))
                        <div class="pt-4 mt-4 border-t border-white/10">
                            <p x-show="!sidebarCollapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                Knowledge Base
                            </p>
                            @php $kbActive = request()->routeIs('admin.knowledge-base.*'); @endphp
                            <a
                                href="{{ route('admin.knowledge-base.index') }}"
                                :class="sidebarCollapsed ? 'justify-center px-2' : 'px-3'"
                                class="flex items-center gap-3 py-2.5 rounded-xl font-medium transition-all duration-150 {{ $kbActive ? 'nav-item-active' : 'nav-item-idle' }}"
                                title="Knowledge Base"
                            >
                                <i data-lucide="brain-circuit" class="w-5 h-5 shrink-0"></i>
                                <span x-show="!sidebarCollapsed" class="truncate">Kelola Pakar / KB</span>
                            </a>
                        </div>
                    @endif
                @endauth
            </nav>
        </aside>

        {{-- Main Content Shell --}}
        <div :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'" class="flex-1 flex flex-col min-w-0 transition-all duration-200">
            {{-- Translucent Header --}}
            <header class="sticky top-0 z-30 h-16 glass-topbar px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Mobile Menu Button --}}
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-xl text-[#14213D] hover:bg-slate-200/70"
                        aria-label="Buka menu navigasi"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    {{-- Desktop Expand Sidebar Button (Top-left when sidebar is collapsed) --}}
                    <button
                        type="button"
                        x-show="sidebarCollapsed"
                        style="display: none;"
                        @click="sidebarCollapsed = false"
                        class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-slate-300 text-[#14213D] text-xs font-semibold transition-colors cursor-pointer"
                        aria-label="Perlebar sidebar"
                        title="Perlebar Sidebar"
                    >
                        <i data-lucide="panel-left-open" class="w-4 h-4 text-[#2563EB]"></i>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-[#14213D] truncate">
                            {{ $header ?? $title ?? 'MotoDiag' }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @auth
                        @php $urgentCount = $urgentReminderCount ?? 0; @endphp
                        @if(Route::has('reminders.index'))
                            <a
                                href="{{ route('reminders.index') }}"
                                class="relative p-2 rounded-xl bg-white/80 backdrop-blur-md border border-slate-200 hover:border-slate-300 text-[#14213D] transition-colors"
                                aria-label="Notifikasi pengingat perawatan"
                                title="Pengingat Perawatan"
                            >
                                <i data-lucide="bell" class="w-4 h-4"></i>
                                @if($urgentCount > 0)
                                    <span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-orange-500 text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                                        {{ $urgentCount }}
                                    </span>
                                @endif
                            </a>
                        @endif
                        <div class="relative" x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-slate-300 transition-colors text-sm cursor-pointer"
                                aria-label="Menu akun pengguna"
                            >
                                <div class="w-7 h-7 rounded-lg bg-[#14213D] text-white flex items-center justify-center text-xs font-bold">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>
                                <div class="hidden sm:block text-left leading-tight">
                                    <div class="font-semibold text-[#14213D] text-xs">{{ auth()->user()->name }}</div>
                                    <div class="text-[11px] text-[#64748B] capitalize">{{ auth()->user()->role }}</div>
                                </div>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-[#64748B]"></i>
                            </button>

                            <div
                                x-show="open"
                                x-transition
                                style="display: none;"
                                class="absolute right-0 mt-2 w-48 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 z-50"
                            >
                                @if(Route::has('profile.edit'))
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#14213D] hover:bg-slate-50">
                                        <i data-lucide="user-cog" class="w-4 h-4 text-[#64748B]"></i>
                                        Profil Saya
                                    </a>
                                @endif
                                @if(Route::has('logout'))
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-[#DC2626] hover:bg-red-50 text-left cursor-pointer">
                                            <i data-lucide="log-out" class="w-4 h-4"></i>
                                            Keluar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endauth
                </div>
            </header>

            {{-- Flash Toast Notifications --}}
            <div class="px-4 sm:px-6 pt-4 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition role="status" class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900 shadow-xs">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-[#16A34A] shrink-0 mt-0.5"></i>
                        <div class="flex-1">{{ session('success') }}</div>
                        <button type="button" @click="show = false" class="text-green-700 hover:text-green-900 cursor-pointer" aria-label="Tutup notifikasi sukses">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('warning'))
                    <div x-data="{ show: true }" x-show="show" x-transition role="alert" class="mb-4 flex items-start gap-3 rounded-xl border border-orange-300 bg-orange-50/95 backdrop-blur-md px-4 py-3 text-sm text-orange-950 shadow-xs">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-orange-500 shrink-0 mt-0.5"></i>
                        <div class="flex-1">{{ session('warning') }}</div>
                        <button type="button" @click="show = false" class="text-orange-700 hover:text-orange-950 cursor-pointer" aria-label="Tutup notifikasi peringatan">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-transition role="alert" class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 shadow-xs">
                        <i data-lucide="alert-octagon" class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5"></i>
                        <div class="flex-1">{{ session('error') }}</div>
                        <button type="button" @click="show = false" class="text-red-700 hover:text-red-900 cursor-pointer" aria-label="Tutup notifikasi kesalahan">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
            </div>

            {{-- Page Body --}}
            <main id="main-content" class="flex-1 px-4 sm:px-6 pb-24 lg:pb-10 max-w-7xl w-full mx-auto">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation (Frosted Glass) --}}
    @auth
        <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/75 backdrop-blur-xl border-t border-white/80 shadow-[0_-8px_24px_-8px_rgba(15,26,48,0.16)] px-2 py-1.5 grid grid-cols-5 gap-1 text-[11px]" aria-label="Navigasi Cepat Mobile">
            @php
                $mobileNav = [
                    ['label' => 'Beranda', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
                    ['label' => 'Motor', 'route' => 'motorcycles.index', 'icon' => 'bike'],
                    ['label' => 'Diagnosis', 'route' => 'diagnoses.create', 'icon' => 'stethoscope'],
                    ['label' => 'Oli', 'route' => 'oil-changes.index', 'icon' => 'droplets'],
                    ['label' => 'Reminder', 'route' => 'reminders.index', 'icon' => 'bell-ring'],
                ];
            @endphp
            @foreach($mobileNav as $m)
                @if(Route::has($m['route']))
                    @php $mActive = request()->routeIs($m['route']); @endphp
                    <a href="{{ route($m['route']) }}" class="flex flex-col items-center justify-center py-1 rounded-lg {{ $mActive ? 'text-[#2563EB] font-semibold' : 'text-[#64748B]' }}">
                        <i data-lucide="{{ $m['icon'] }}" class="w-5 h-5 mb-0.5"></i>
                        <span>{{ $m['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
    @endauth

    {{-- Global Animated Motorcycle Gear Loading Overlay --}}
    <x-gear-loader
        id="global-gear-loader"
        text-id="global-gear-loader-text"
        message="Memuat data MotoDiag..."
        submessage="Menyiapkan data kendaraan & sistem pakar"
    />

    @livewireScripts
</body>
</html>
