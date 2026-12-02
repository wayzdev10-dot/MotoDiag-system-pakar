@extends('layouts.app', ['title' => 'Dashboard', 'header' => 'Dashboard MotoDiag'])

@section('content')
    @if(! $active_motorcycle)
        {{-- Helpful Empty State when user has no motorcycle yet --}}
        <section class="glass-dark-panel rounded-2xl p-8 sm:p-10 text-white text-center max-w-2xl mx-auto">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#2563EB]/25 border border-[#60A5FA]/30 flex items-center justify-center mb-4">
                <i data-lucide="bike" class="w-8 h-8 text-[#60A5FA]"></i>
            </div>
            <h2 class="text-2xl font-extrabold">Selamat Datang di MotoDiag, {{ auth()->user()->name }}!</h2>
            <p class="text-sm text-slate-300 mt-2 max-w-lg mx-auto">
                Tambahkan sepeda motor pertama Anda untuk mengaktifkan diagnosis Sistem Pakar Forward Chaining, pemantauan oli, pencatatan odometer, dan pengingat perawatan.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('motorcycles.create') }}" class="btn-primary px-6 py-3">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Daftarkan Motor Pertama
                </a>
            </div>
        </section>
    @else
        <div class="space-y-6">
            {{-- Active Motorcycle Hero + Quick Actions --}}
            <section class="glass-dark-panel rounded-2xl p-6 text-white">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-white/10 border border-white/15 overflow-hidden flex items-center justify-center shrink-0">
                            @if($active_motorcycle->photo_path)
                                <img src="{{ route('files.show', ['type' => 'motorcycle', 'id' => $active_motorcycle->id]) }}" alt="Foto {{ $active_motorcycle->display_name }}" class="w-full h-full object-cover">
                            @else
                                <i data-lucide="bike" class="w-8 h-8 text-[#60A5FA]"></i>
                            @endif
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#2563EB] text-[11px] font-bold">Motor Aktif</span>
                                @if($active_motorcycle->plate_no)
                                    <span class="text-xs font-semibold text-slate-300">{{ $active_motorcycle->plate_no }}</span>
                                @endif
                            </div>
                            <h2 class="text-xl sm:text-2xl font-extrabold mt-1">{{ $active_motorcycle->brand }} {{ $active_motorcycle->model }}</h2>
                            <p class="text-xs text-slate-300">
                                {{ $active_motorcycle->year ?? 'Tahun tidak diisi' }} &bull;
                                Odometer terakhir: <strong class="text-white tabular-nums">{{ number_format($active_motorcycle->last_odometer_km, 0, ',', '.') }} km</strong>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('diagnoses.create') }}" class="btn-primary text-xs">
                            <i data-lucide="stethoscope" class="w-4 h-4"></i>
                            Mulai Diagnosis
                        </a>
                        <a href="{{ route('odometer-logs.index') }}" class="px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <i data-lucide="gauge" class="w-4 h-4"></i>
                            Catat KM
                        </a>
                        <a href="{{ route('oil-changes.create') }}" class="px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <i data-lucide="droplets" class="w-4 h-4"></i>
                            Ganti Oli
                        </a>
                        <a href="{{ route('service-records.create') }}" class="px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <i data-lucide="wrench" class="w-4 h-4"></i>
                            Catat Servis
                        </a>
                    </div>
                </div>

                @if($motorcycles->count() > 1)
                    <div class="mt-4 pt-4 border-t border-white/10 flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-slate-300">Ganti Motor Aktif:</span>
                        @foreach($motorcycles as $moto)
                            @if(! $moto->is_active)
                                <form method="POST" action="{{ route('motorcycles.activate', $moto) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-slate-200 font-medium cursor-pointer transition-colors">
                                        {{ $moto->brand }} {{ $moto->model }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- KPI Metric Cards --}}
            <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
                {{-- Odometer Card --}}
                <div class="md-card md-card-interactive p-5 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#2563EB] to-[#38BDF8]"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#52637A]">Odometer Terakhir</span>
                        <div class="w-9 h-9 rounded-xl bg-blue-500/12 border border-blue-500/20 text-[#2563EB] flex items-center justify-center"><i data-lucide="gauge" class="w-4 h-4"></i></div>
                    </div>
                    <div class="text-2xl font-extrabold text-[#0F1A30] tabular-nums mt-2.5">{{ number_format($active_motorcycle->last_odometer_km, 0, ',', '.') }} km</div>
                    <p class="text-[11px] text-[#52637A] mt-1">
                        {{ $latest_odometer ? 'Diperbarui ' . $latest_odometer->recorded_at->format('d M Y') : 'Belum ada log odometer' }}
                    </p>
                </div>

                {{-- Oil Monitoring Card --}}
                <div class="md-card md-card-interactive p-5 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#F59E0B] to-[#FBBF24]"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#52637A]">Monitoring Oli</span>
                        <div class="w-9 h-9 rounded-xl bg-amber-500/12 border border-amber-500/25 text-[#D97706] flex items-center justify-center"><i data-lucide="droplets" class="w-4 h-4"></i></div>
                    </div>
                    @if($oil_monitoring)
                        <div class="text-2xl font-extrabold tabular-nums mt-2.5 {{ ($oil_monitoring['remaining_km'] ?? 1) <= 0 ? 'text-[#DC2626]' : 'text-[#0F1A30]' }}">
                            @if($oil_monitoring['remaining_km'] === null)
                                {{ number_format($oil_monitoring['distance_used_km'], 0, ',', '.') }} km dipakai
                            @elseif($oil_monitoring['remaining_km'] < 0)
                                Lewat {{ number_format(abs($oil_monitoring['remaining_km']), 0, ',', '.') }} km
                            @else
                                Sisa {{ number_format($oil_monitoring['remaining_km'], 0, ',', '.') }} km
                            @endif
                        </div>
                        <p class="text-[11px] text-[#52637A] mt-1 truncate">
                            {{ $oil_monitoring['brand'] }} {{ $oil_monitoring['viscosity'] }} &bull; terpakai {{ number_format($oil_monitoring['distance_used_km'], 0, ',', '.') }} km
                        </p>
                    @else
                        <div class="text-base font-bold text-[#52637A] mt-2.5">Belum dicatat</div>
                        <a href="{{ route('oil-changes.create') }}" class="text-xs font-semibold text-[#2563EB] hover:underline mt-1 inline-block">Catat ganti oli &rarr;</a>
                    @endif
                </div>

                {{-- Reminders Card --}}
                <div class="md-card md-card-interactive p-5 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#DC2626] to-[#F97316]"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#52637A]">Pengingat Aktif</span>
                        <div class="w-9 h-9 rounded-xl bg-red-500/12 border border-red-500/20 text-[#DC2626] flex items-center justify-center"><i data-lucide="bell-ring" class="w-4 h-4"></i></div>
                    </div>
                    @php
                        $urgentCount = $upcoming_reminders->whereIn('status', ['overdue', 'due', 'upcoming'])->count();
                    @endphp
                    <div class="text-2xl font-extrabold text-[#0F1A30] tabular-nums mt-2.5">{{ $upcoming_reminders->count() }}</div>
                    <p class="text-[11px] mt-1 {{ $urgentCount > 0 ? 'text-[#DC2626] font-semibold' : 'text-[#52637A]' }}">
                        {{ $urgentCount > 0 ? "{$urgentCount} pengingat perlu perhatian" : 'Semua jadwal terkendali' }}
                    </p>
                </div>

                {{-- Expense Card --}}
                <div class="md-card md-card-interactive p-5 relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#16A34A] to-[#10B981]"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#52637A]">Pengeluaran Bulan Ini</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-[#16A34A] flex items-center justify-center"><i data-lucide="wallet" class="w-4 h-4"></i></div>
                    </div>
                    <div class="text-2xl font-extrabold text-[#0F1A30] tabular-nums mt-2.5">Rp {{ number_format($expense_summary['month_total'], 0, ',', '.') }}</div>
                    <p class="text-[11px] text-[#52637A] mt-1 tabular-nums">
                        Total tahun ini: Rp {{ number_format($expense_summary['year_total'], 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Lower Panels --}}
            <div class="grid lg:grid-cols-2 gap-6">
                {{-- Upcoming Reminders --}}
                <section class="md-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-[#14213D]">Pengingat Perawatan Terdekat</h3>
                        <a href="{{ route('reminders.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Kelola semua</a>
                    </div>
                    @if($upcoming_reminders->isEmpty())
                        <p class="text-sm text-[#64748B]">Belum ada pengingat aktif untuk motor ini.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach($upcoming_reminders as $rem)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                    <div>
                                        <p class="font-semibold text-[#14213D]">{{ $rem->title }}</p>
                                        <p class="text-xs text-[#64748B]">
                                            @if($rem->target_date) Tgl: {{ $rem->target_date->format('d M Y') }} @endif
                                            @if($rem->target_km) &bull; KM: {{ number_format($rem->target_km, 0, ',', '.') }} @endif
                                        </p>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase shrink-0
                                        {{ in_array($rem->status, ['overdue', 'due']) ? 'bg-red-100 text-red-800' : ($rem->status === 'upcoming' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ $rem->status }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Recent Diagnoses --}}
                <section class="md-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-[#14213D]">Diagnosis Terbaru</h3>
                        <a href="{{ route('diagnoses.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Lihat riwayat</a>
                    </div>
                    @if($recent_diagnoses->isEmpty())
                        <div class="text-sm text-[#64748B]">
                            Belum ada sesi diagnosis untuk motor ini.
                            <a href="{{ route('diagnoses.create') }}" class="text-[#2563EB] font-semibold hover:underline ml-1">Mulai diagnosis &rarr;</a>
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach($recent_diagnoses as $diag)
                                <a href="{{ route('diagnoses.show', $diag) }}" class="py-2.5 flex items-center justify-between gap-3 text-sm hover:bg-slate-50 -mx-2 px-2 rounded-lg transition-colors">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[#14213D] truncate">{{ $diag->complaint }}</p>
                                        <p class="text-xs text-[#64748B]">{{ $diag->diagnosis_date->format('d M Y, H:i') }}</p>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase shrink-0
                                        {{ $diag->status === 'completed' ? 'bg-green-100 text-green-800' : ($diag->status === 'referred' ? 'bg-orange-100 text-orange-800 border border-orange-300' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $diag->status_label }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            {{-- Recent Services --}}
            <section class="md-card p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-[#14213D]">Riwayat Servis Terbaru</h3>
                    <a href="{{ route('service-records.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">Semua servis</a>
                </div>
                @if($recent_services->isEmpty())
                    <p class="text-sm text-[#64748B]">Belum ada catatan servis untuk motor ini.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($recent_services as $srv)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-semibold text-[#14213D]">{{ $srv->service_type }} @if($srv->component_name) <span class="text-xs text-[#64748B] font-normal">({{ $srv->component_name }})</span> @endif</p>
                                    <p class="text-xs text-[#64748B]">{{ $srv->service_date->format('d M Y') }} @if($srv->odometer_km) &bull; {{ number_format($srv->odometer_km, 0, ',', '.') }} km @endif</p>
                                </div>
                                <span class="font-bold text-[#14213D] tabular-nums shrink-0">Rp {{ number_format((float) $srv->cost, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    @endif
@endsection
