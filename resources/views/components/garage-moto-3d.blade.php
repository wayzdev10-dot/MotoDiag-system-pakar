@props([
    'motorcycleName' => 'MotoDiag Garage',
    'plateNo' => null,
    'odometerKm' => null,
    'heightClass' => 'h-72 sm:h-80',
])

<section
    data-garage-3d
    {{ $attributes->merge(['class' => 'glass-dark-panel rounded-3xl overflow-hidden text-white relative']) }}
>
    {{-- Top Telemetry HUD Bar --}}
    <div class="relative z-10 px-5 pt-4 pb-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-2 h-2 rounded-full bg-[#38BDF8] shadow-[0_0_8px_#38bdf8] shrink-0"></span>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#38BDF8] leading-none">3D Garage Showroom</p>
                <p class="text-sm font-extrabold text-white truncate mt-0.5">{{ $motorcycleName }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            @if($plateNo)
                <span class="px-2.5 py-0.5 rounded-lg bg-white/10 border border-white/15 font-mono font-semibold text-blue-200">
                    {{ $plateNo }}
                </span>
            @endif
            @if($odometerKm !== null)
                <span class="px-2.5 py-0.5 rounded-lg bg-[#2563EB]/30 border border-blue-400/35 font-mono font-bold text-white tabular-nums">
                    {{ number_format((int) $odometerKm, 0, ',', '.') }} km
                </span>
            @endif
        </div>
    </div>

    {{-- 3D WebGL Canvas Stage --}}
    <div class="relative w-full {{ $heightClass }}">
        <div data-garage-canvas class="w-full h-full flex items-center justify-center">
            {{-- Fallback while Three.js chunk loads (or if WebGL unavailable) --}}
            <div class="text-center space-y-2 text-slate-300 px-4">
                <x-gear-loader :overlay="false" message="Menyiapkan 3D Garage Showroom..." class="text-xs text-blue-200 justify-center" />
            </div>
        </div>

        {{-- Subtle bottom gradient for HUD controls legibility --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#09101E]/85 to-transparent"></div>

        {{-- Bottom Interactive Controls --}}
        <div class="absolute inset-x-0 bottom-3 z-10 px-4 flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <span class="text-slate-300/90 hidden sm:inline">Geser (drag) untuk memutar model 360&deg;</span>

            <div class="flex items-center gap-1.5 ml-auto">
                <button type="button" data-garage-view="showroom" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 font-semibold text-slate-100 cursor-pointer transition-colors">
                    3/4
                </button>
                <button type="button" data-garage-view="side" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 font-semibold text-slate-100 cursor-pointer transition-colors">
                    Samping
                </button>
                <button type="button" data-garage-view="front" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 font-semibold text-slate-100 cursor-pointer transition-colors">
                    Depan
                </button>
                <button type="button" data-garage-toggle class="px-2.5 py-1 rounded-lg bg-[#2563EB]/45 hover:bg-[#2563EB]/65 border border-blue-400/40 font-semibold text-white cursor-pointer transition-colors">
                    <span data-garage-toggle-label>Jeda Putar</span>
                </button>
            </div>
        </div>
    </div>
</section>
