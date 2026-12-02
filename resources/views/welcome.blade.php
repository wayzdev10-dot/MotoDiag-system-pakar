<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
    <title>MotoDiag — Sistem Pakar Diagnosis &amp; Perawatan Sepeda Motor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full text-white antialiased motodiag-dark-canvas motodiag-tech-grid">
    <header class="sticky top-0 z-30 bg-[#0B1222]/70 backdrop-blur-xl border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo.jpeg') }}" alt="Logo MotoDiag" class="w-10 h-10 rounded-xl object-cover shadow-md ring-1 ring-white/20">
                <div>
                    <span class="font-extrabold text-lg tracking-tight text-white block leading-none">
                        Moto<span class="text-[#38BDF8]">Diag</span>
                    </span>
                    <span class="text-[10px] text-slate-300 block leading-tight mt-0.5">Diagnosa &bull; Panduan &bull; Perawatan</span>
                </div>
            </a>
            <div class="flex items-center gap-3">
                @auth
                    @if(Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}" class="btn-primary">Buka Dashboard</a>
                    @endif
                @else
                    @if(Route::has('login'))
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-sm font-semibold text-white transition-colors">Masuk</a>
                    @endif
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-primary">Daftar Gratis</a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
        <div class="grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-500/15 border border-blue-400/30 backdrop-blur-md text-xs font-semibold text-blue-200">
                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-[#38BDF8]"></i>
                    Sistem Pakar Forward Chaining + Rekam Medis Motor
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                    Diagnosis Awal &amp; Monitoring Perawatan <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#60A5FA] to-[#38BDF8]">Sepeda Motor Anda</span>
                </h1>
                <p class="text-base sm:text-lg text-slate-300 max-w-2xl leading-relaxed">
                    Dapatkan gambaran awal kemungkinan kerusakan berbasis aturan pakar tervalidasi, lacak riwayat kerusakan per motor, catat penggantian oli dan odometer dengan foto bukti, serta atur pengingat perawatan berdasarkan tanggal dan kilometer.
                </p>
                <div class="flex flex-wrap gap-3 pt-2">
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">
                            <i data-lucide="stethoscope" class="w-5 h-5"></i>
                            Mulai Diagnosis Sekarang
                        </a>
                    @endif
                    @if(Route::has('login'))
                        <a href="{{ route('login') }}" class="px-6 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 backdrop-blur-md text-base font-semibold text-white transition-colors">
                            Masuk ke Akun
                        </a>
                    @endif
                </div>
                <div class="rounded-2xl border border-orange-400/45 bg-orange-500/15 backdrop-blur-md p-4 text-xs text-orange-100 flex items-start gap-3 max-w-2xl">
                    <i data-lucide="shield-alert" class="w-4 h-4 text-orange-400 shrink-0 mt-0.5"></i>
                    <span><strong class="text-orange-300">Disclaimer:</strong> {{ config('motordiag.disclaimer') }}</span>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="glass-auth-dark rounded-3xl p-6 sm:p-7 text-white space-y-5">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                        <div>
                            <p class="text-xs text-[#38BDF8] uppercase tracking-wider font-semibold">Arsitektur Transparan</p>
                            <h2 class="text-lg font-bold mt-0.5">Dua Domain Terintegrasi</h2>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-[#2563EB]/25 border border-[#60A5FA]/35 text-xs font-semibold text-blue-200">
                            Deep Glass UI
                        </span>
                    </div>
                    <div class="space-y-3 text-sm">
                        <div class="p-4 rounded-2xl glass-subtile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center shrink-0">
                                <i data-lucide="brain-circuit" class="w-5 h-5 text-[#60A5FA]"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Forward Chaining Engine (Python)</p>
                                <p class="text-xs text-slate-300 mt-0.5">Evaluasi gejala yes/no/unknown secara deterministik dari rule yang disetujui pakar.</p>
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl glass-subtile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center shrink-0">
                                <i data-lucide="history" class="w-5 h-5 text-emerald-400"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Rekam Medis &amp; History Checker</p>
                                <p class="text-xs text-slate-300 mt-0.5">Menampilkan konteks riwayat perbaikan motor yang sama secara terpisah dari inferensi.</p>
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl glass-subtile flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center shrink-0">
                                <i data-lucide="droplets" class="w-5 h-5 text-amber-400"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-white">Oli, Odometer, Servis &amp; Reminder</p>
                                <p class="text-xs text-slate-300 mt-0.5">Foto bukti tersimpan aman, kalkulasi jarak oli akurat, pengingat tanggal &amp; kilometer.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Interactive 3D Rotating Motorcycle in Garage Showcase --}}
        <section class="pt-2">
            <x-garage-moto-3d
                motorcycle-name="MotoDiag Virtual Garage — 360° Interactive Showroom"
                plate-no="GARAGE BAY 01"
                height-class="h-72 sm:h-[380px]"
            />
        </section>
    </main>
</body>
</html>
