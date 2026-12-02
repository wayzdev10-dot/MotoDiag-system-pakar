@extends('layouts.app', ['title' => 'Odometer Tracking', 'header' => 'Monitoring & Log Odometer'])

@section('content')
    @if($motorcycles->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-blue-500/12 border border-blue-500/20 text-[#2563EB] flex items-center justify-center mb-4">
                <i data-lucide="gauge" class="w-7 h-7"></i>
            </div>
            <h2 class="font-bold text-[#0F1A30] text-lg">Belum Ada Motor</h2>
            <p class="text-sm text-[#52637A] mt-1">Tambahkan motor terlebih dahulu untuk mencatat kilometer odometer.</p>
            <a href="{{ route('motorcycles.create') }}" class="btn-primary mt-4">Tambah Motor</a>
        </div>
    @else
        @php
            $motorMeta = $motorcycles->mapWithKeys(fn ($m) => [
                $m->id => [
                    'km' => (int) $m->last_odometer_km,
                    'name' => $m->display_name,
                    'plate' => $m->plate_no ?? 'TANPA PLAT',
                ],
            ])->all();
            $initialMotoId = (int) old('motorcycle_id', $selectedMotorcycleId ?? $motorcycles->first()->id);
            $initialKm = (int) old('reading_km', $motorMeta[$initialMotoId]['km'] ?? 0);
        @endphp

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Motorcycle Odometer Instrument Cluster + Input Form --}}
            <section
                class="lg:col-span-5 space-y-5"
                x-data="{
                    preview: null,
                    fileName: '',
                    motorMeta: @js($motorMeta),
                    motorcycleId: '{{ $initialMotoId }}',
                    currentKm: {{ $motorMeta[$initialMotoId]['km'] ?? 0 }},
                    readingKm: {{ $initialKm }},
                    showCorrection: {{ session('odometer_conflict') || old('confirm_lower_reading') ? 'true' : 'false' }},
                    get numericReading() {
                        const n = parseInt(this.readingKm, 10);
                        return Number.isNaN(n) || n < 0 ? 0 : Math.min(n, 9999999);
                    },
                    get deltaKm() {
                        return this.numericReading - this.currentKm;
                    },
                    get isLower() {
                        return this.numericReading < this.currentKm;
                    },
                    get digits() {
                        const str = String(this.numericReading);
                        const len = Math.max(6, str.length);
                        return str.padStart(len, '0').split('');
                    },
                    get arcProgress() {
                        // Visual progress within the current 1,000 km milestone cycle
                        const mod = this.numericReading % 1000;
                        const ratio = mod === 0 && this.numericReading > 0 ? 1 : mod / 1000;
                        return Math.round(ratio * 220);
                    },
                    onMotorChange() {
                        const meta = this.motorMeta[this.motorcycleId];
                        if (meta) {
                            this.currentKm = meta.km;
                            this.readingKm = meta.km;
                            this.showCorrection = false;
                        }
                    },
                    stepKm(amount) {
                        const next = Math.max(0, Math.min(9999999, this.numericReading + amount));
                        this.readingKm = next;
                        if (next < this.currentKm) this.showCorrection = true;
                    },
                    formatKm(v) {
                        return new Intl.NumberFormat('id-ID').format(v);
                    }
                }"
            >
                <form method="POST" action="{{ route('odometer-logs.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    {{-- Realistic Motorcycle Digital-Mechanical Odometer Instrument Cluster --}}
                    <div class="glass-dark-panel rounded-3xl p-5 sm:p-6 text-white space-y-4">
                        {{-- Cluster Top Telemetry Row --}}
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="w-2 h-2 rounded-full shrink-0"
                                    :class="isLower ? 'bg-orange-400 shadow-[0_0_8px_#fb923c]' : 'bg-emerald-400 shadow-[0_0_8px_#34d399]'"
                                ></span>
                                <span class="font-bold tracking-wider uppercase text-slate-200 truncate" x-text="(motorMeta[motorcycleId] || {}).name || 'Motor'"></span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md bg-white/10 border border-white/15 font-mono text-[11px] font-semibold text-blue-200 shrink-0" x-text="(motorMeta[motorcycleId] || {}).plate || '-'"></span>
                        </div>

                        {{-- Semi-Circular Instrument Arc Gauge --}}
                        <div class="relative flex flex-col items-center pt-1">
                            <svg viewBox="0 0 240 124" class="w-full max-w-[260px] h-auto overflow-visible" aria-hidden="true">
                                <defs>
                                    <linearGradient id="odoArcGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#38BDF8" />
                                        <stop offset="60%" stop-color="#2563EB" />
                                        <stop offset="100%" stop-color="#60A5FA" />
                                    </linearGradient>
                                    <linearGradient id="odoWarnGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#FB923C" />
                                        <stop offset="100%" stop-color="#EA580C" />
                                    </linearGradient>
                                </defs>

                                {{-- Background Track Arc --}}
                                <path
                                    d="M 28 112 A 92 92 0 0 1 212 112"
                                    fill="none"
                                    stroke="rgba(148,163,184,0.18)"
                                    stroke-width="10"
                                    stroke-linecap="round"
                                />

                                {{-- Dashed Technical Sub-Track --}}
                                <path
                                    d="M 42 112 A 78 78 0 0 1 198 112"
                                    fill="none"
                                    stroke="rgba(148,163,184,0.22)"
                                    stroke-width="2"
                                    stroke-dasharray="2 8"
                                />

                                {{-- Active Illuminated Arc --}}
                                <path
                                    d="M 28 112 A 92 92 0 0 1 212 112"
                                    fill="none"
                                    :stroke="isLower ? 'url(#odoWarnGrad)' : 'url(#odoArcGrad)'"
                                    stroke-width="10"
                                    stroke-linecap="round"
                                    stroke-dasharray="289"
                                    :stroke-dashoffset="Math.max(0, 289 - Math.round((arcProgress / 220) * 289))"
                                    class="transition-all duration-300"
                                />

                                {{-- Scale Labels --}}
                                <text x="20" y="122" fill="#94A3B8" font-size="9" font-family="monospace">0</text>
                                <text x="112" y="14" fill="#94A3B8" font-size="9" font-family="monospace">500</text>
                                <text x="202" y="122" fill="#94A3B8" font-size="9" font-family="monospace">1K</text>
                            </svg>

                            {{-- Center Status Label inside Arc --}}
                            <div class="-mt-12 text-center space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#38BDF8] block">TOTAL ODOMETER</span>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                     :class="deltaKm > 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : (isLower ? 'bg-orange-500/25 text-orange-200 border border-orange-400/45' : 'bg-white/10 text-slate-300 border border-white/15')">
                                    <template x-if="deltaKm > 0">
                                        <span x-text="`+${formatKm(deltaKm)} km dari catatan terakhir`"></span>
                                    </template>
                                    <template x-if="deltaKm === 0">
                                        <span>Sama dengan catatan terakhir</span>
                                    </template>
                                    <template x-if="isLower">
                                        <span x-text="`${formatKm(deltaKm)} km (Mode Koreksi)`"></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Mechanical / Digital Drum Roller Window --}}
                        <div class="odo-bezel rounded-2xl p-3 sm:p-4">
                            <div class="flex items-center justify-center gap-1.5 sm:gap-2">
                                <div class="flex items-center gap-1 sm:gap-1.5" role="status" aria-live="polite" :aria-label="`Angka odometer ${formatKm(numericReading)} kilometer`">
                                    <template x-for="(digit, idx) in digits" :key="idx">
                                        <div
                                            class="w-9 h-12 sm:w-11 sm:h-14 rounded-lg flex items-center justify-center relative select-none font-mono font-extrabold text-2xl sm:text-3xl tracking-tight transition-all duration-150"
                                            :class="idx === digits.length - 1 ? (isLower ? 'odo-drum-warn text-white' : 'odo-drum-accent text-white') : 'odo-drum text-slate-100'"
                                        >
                                            <div class="absolute inset-x-0 top-1/2 h-px bg-white/10 pointer-events-none"></div>
                                            <span x-text="digit" class="relative z-10 drop-shadow-sm"></span>
                                        </div>
                                    </template>
                                </div>
                                <div class="pl-1.5 sm:pl-2 flex flex-col justify-end self-end pb-1">
                                    <span class="text-xs font-extrabold tracking-widest text-[#38BDF8]">KM</span>
                                </div>
                            </div>
                        </div>

                        {{-- Quick Stepper Controls (Dial like an Odometer!) --}}
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <button type="button" @click="stepKm(-50)" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-[11px] font-bold text-slate-200 tabular-nums cursor-pointer transition-colors">-50</button>
                                <button type="button" @click="stepKm(-10)" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-[11px] font-bold text-slate-200 tabular-nums cursor-pointer transition-colors">-10</button>
                                <button type="button" @click="stepKm(10)" class="px-2.5 py-1.5 rounded-lg bg-[#2563EB]/30 hover:bg-[#2563EB]/50 border border-blue-400/35 text-[11px] font-bold text-blue-100 tabular-nums cursor-pointer transition-colors">+10</button>
                                <button type="button" @click="stepKm(50)" class="px-2.5 py-1.5 rounded-lg bg-[#2563EB]/30 hover:bg-[#2563EB]/50 border border-blue-400/35 text-[11px] font-bold text-blue-100 tabular-nums cursor-pointer transition-colors">+50</button>
                                <button type="button" @click="stepKm(100)" class="px-2.5 py-1.5 rounded-lg bg-[#2563EB]/30 hover:bg-[#2563EB]/50 border border-blue-400/35 text-[11px] font-bold text-blue-100 tabular-nums cursor-pointer transition-colors">+100</button>
                                <button type="button" @click="stepKm(500)" class="px-2.5 py-1.5 rounded-lg bg-[#2563EB]/30 hover:bg-[#2563EB]/50 border border-blue-400/35 text-[11px] font-bold text-blue-100 tabular-nums cursor-pointer transition-colors">+500</button>
                            </div>

                            {{-- Direct Numeric Input Synced with Drum --}}
                            <div class="pt-1">
                                <label for="reading_km" class="block text-[11px] font-semibold text-slate-300 mb-1">Input Langsung Angka Odometer (km) *</label>
                                <div class="relative">
                                    <input
                                        id="reading_km"
                                        name="reading_km"
                                        type="number"
                                        min="0"
                                        max="9999999"
                                        x-model="readingKm"
                                        @input="if (Number(readingKm) < currentKm) showCorrection = true"
                                        required
                                        class="w-full rounded-xl bg-white/10 border border-white/20 focus:border-[#38BDF8] focus:bg-white/15 focus:outline-none px-4 py-2.5 pr-12 font-mono font-bold text-base text-white tabular-nums placeholder-slate-400 transition-colors"
                                        placeholder="Masukkan angka speedometer"
                                    >
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-300">km</span>
                                </div>
                                @error('reading_km') <p class="mt-1.5 text-xs text-orange-300 font-medium">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Supporting Metadata & Photo Evidence Glass Card --}}
                    <div class="md-card p-5 sm:p-6 space-y-4">
                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="motorcycle_id" class="block text-xs font-bold uppercase tracking-wider text-[#52637A] mb-1.5">Motor *</label>
                                <select id="motorcycle_id" name="motorcycle_id" x-model="motorcycleId" @change="onMotorChange()" required class="md-input">
                                    @foreach($motorcycles as $moto)
                                        <option value="{{ $moto->id }}" @selected($initialMotoId === $moto->id)>
                                            {{ $moto->brand }} {{ $moto->model }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="recorded_at" class="block text-xs font-bold uppercase tracking-wider text-[#52637A] mb-1.5">Waktu Pencatatan</label>
                                <input
                                    id="recorded_at"
                                    name="recorded_at"
                                    type="datetime-local"
                                    value="{{ old('recorded_at', now()->format('Y-m-d\TH:i')) }}"
                                    class="md-input text-xs"
                                >
                            </div>
                        </div>

                        {{-- Styled Photo Odometer Dropzone --}}
                        <div>
                            <label for="photo" class="block text-xs font-bold uppercase tracking-wider text-[#52637A] mb-1.5">
                                Foto Panel Odometer <span class="font-normal normal-case text-[#52637A]">(Opsional, maks 5MB — bukti dokumentasi)</span>
                            </label>
                            <label
                                for="photo"
                                class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300/90 hover:border-[#2563EB] bg-white/60 hover:bg-blue-50/40 p-4 text-center cursor-pointer transition-colors"
                            >
                                <div class="w-9 h-9 rounded-xl bg-blue-500/12 text-[#2563EB] flex items-center justify-center">
                                    <i data-lucide="camera" class="w-4 h-4"></i>
                                </div>
                                <div class="text-xs">
                                    <span class="font-semibold text-[#2563EB]" x-text="fileName ? fileName : 'Klik untuk pilih foto speedometer'"></span>
                                    <span class="block text-[11px] text-[#52637A] mt-0.5">JPG, PNG, WEBP &bull; Angka tetap dikonfirmasi manual</span>
                                </div>
                                <input
                                    id="photo"
                                    name="photo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="const f = $event.target.files[0]; fileName = f ? f.name : ''; preview = f ? URL.createObjectURL(f) : null;"
                                    class="sr-only"
                                >
                            </label>
                            @error('photo') <p class="mt-1 text-xs text-orange-700">{{ $message }}</p> @enderror

                            <template x-if="preview">
                                <div class="mt-3 p-2.5 rounded-xl border border-slate-200 bg-white/80">
                                    <img :src="preview" alt="Pratinjau foto odometer" class="h-36 w-full object-cover rounded-lg">
                                    <p class="text-[11px] text-[#52637A] mt-1.5">Pastikan angka pada drum odometer di atas sesuai dengan foto ini.</p>
                                </div>
                            </template>
                        </div>

                        {{-- Orange Lower-Reading Confirmation Alert --}}
                        <div x-show="showCorrection || isLower" style="display: none;" class="rounded-xl border border-orange-300 bg-orange-50/95 p-4 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-orange-800">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-orange-500 shrink-0"></i>
                                Konfirmasi Kilometer Lebih Rendah / Koreksi
                            </div>
                            <p class="text-xs text-orange-950 leading-relaxed">
                                Riwayat sebelumnya tidak akan dihapus. Centang konfirmasi dan tuliskan alasan (misalnya penggantian panel speedometer atau koreksi salah input sebelumnya).
                            </p>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-orange-950 cursor-pointer">
                                <input type="checkbox" name="confirm_lower_reading" value="1" @checked(old('confirm_lower_reading')) class="rounded border-orange-400 text-orange-600 focus:ring-orange-500">
                                <span>Saya mengonfirmasi angka kilometer ini sudah benar</span>
                            </label>
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-[#52637A] mb-1.5">Catatan / Alasan Koreksi</label>
                            <input id="notes" name="notes" type="text" value="{{ old('notes') }}" class="md-input" placeholder="Opsional (wajib diisi jika km lebih rendah)">
                            @error('notes') <p class="mt-1 text-xs text-orange-700">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="btn-primary w-full py-2.5">
                            <i data-lucide="gauge" class="w-4 h-4"></i>
                            Konfirmasi &amp; Simpan Kilometer
                        </button>
                    </div>
                </form>
            </section>

            {{-- Right Column: Odometer Log History --}}
            <section class="lg:col-span-7 space-y-4">
                <div class="md-card p-4 flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" action="{{ route('odometer-logs.index') }}" class="flex items-center gap-2">
                        <label for="filter_moto" class="text-xs font-bold uppercase tracking-wider text-[#52637A]">Filter Motor:</label>
                        <select id="filter_moto" name="motorcycle_id" onchange="this.form.submit()" class="md-input py-1.5 w-auto">
                            @foreach($motorcycles as $moto)
                                <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>
                                    {{ $moto->brand }} {{ $moto->model }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                    @if($selectedMotorcycle)
                        <div class="odo-bezel px-3.5 py-1.5 rounded-xl flex items-center gap-2 text-white">
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#38BDF8]">ODO</span>
                            <span class="font-mono font-extrabold text-sm tabular-nums tracking-wider">{{ number_format($selectedMotorcycle->last_odometer_km, 0, ',', '.') }}</span>
                            <span class="text-[10px] font-bold text-slate-300">KM</span>
                        </div>
                    @endif
                </div>

                <div class="md-card divide-y divide-slate-200/70 overflow-hidden">
                    <div class="px-5 py-3.5 bg-white/50 border-b border-slate-200/70 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#0F1A30]">Riwayat Pembacaan Odometer</h2>
                        <span class="text-xs text-[#52637A] tabular-nums">{{ $logs->total() }} catatan</span>
                    </div>

                    @forelse($logs as $log)
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-white/45 transition-colors">
                            <div class="flex items-start gap-3.5">
                                @if($log->photo_path)
                                    <a href="{{ route('files.show', ['type' => 'odometer', 'id' => $log->id]) }}" target="_blank" class="shrink-0 group relative">
                                        <img src="{{ route('files.show', ['type' => 'odometer', 'id' => $log->id]) }}" alt="Foto odometer {{ $log->reading_km }} km" class="w-16 h-16 rounded-xl object-cover border border-slate-200 shadow-xs group-hover:scale-105 transition-transform">
                                    </a>
                                @else
                                    <div class="w-12 h-12 rounded-xl bg-blue-500/12 border border-blue-500/20 text-[#2563EB] flex items-center justify-center shrink-0">
                                        <i data-lucide="gauge" class="w-5 h-5"></i>
                                    </div>
                                @endif

                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Mini Odometer Readout Pill --}}
                                        <span class="odo-bezel inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-white font-mono text-sm font-extrabold tabular-nums">
                                            {{ number_format($log->reading_km, 0, ',', '.') }}
                                            <span class="text-[10px] text-[#38BDF8] font-bold">KM</span>
                                        </span>

                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $log->input_source === 'photo_confirmed' ? 'bg-blue-100 text-blue-800 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                            {{ $log->input_source === 'photo_confirmed' ? 'Foto Terkonfirmasi' : 'Manual' }}
                                        </span>

                                        @if($log->is_correction)
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-300">Koreksi</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-[#52637A]">{{ $log->recorded_at->format('d M Y, H:i') }} &bull; {{ $log->motorcycle?->display_name }}</p>
                                    @if($log->notes)
                                        <p class="text-xs text-[#0F1A30] font-medium">{{ $log->notes }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-sm text-[#52637A]">Belum ada riwayat pembacaan odometer.</div>
                    @endforelse
                </div>

                <div>{{ $logs->links() }}</div>

                {{-- 3D Rotating Motorcycle in Garage Showcase (fills open space cleanly) --}}
                <x-garage-moto-3d
                    :motorcycle-name="$selectedMotorcycle?->display_name ?? 'MotoDiag Garage'"
                    :plate-no="$selectedMotorcycle?->plate_no"
                    :odometer-km="$selectedMotorcycle?->last_odometer_km"
                    height-class="h-72 sm:h-80"
                />
            </section>
        </div>
    @endif
@endsection
