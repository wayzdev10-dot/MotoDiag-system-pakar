@props([
    'id' => null,
    'textId' => null,
    'message' => 'Memuat data MotoDiag...',
    'submessage' => 'Mohon tunggu sebentar',
    'overlay' => true,
])

@if($overlay)
    <div
        @if($id) id="{{ $id }}" @endif
        {{ $attributes->merge(['class' => 'fixed inset-0 z-[70] hidden items-center justify-center bg-[#09101E]/65 backdrop-blur-md p-4']) }}
        role="status"
        aria-live="polite"
    >
        <div class="glass-auth-dark rounded-3xl px-8 py-7 max-w-sm w-full text-center text-white space-y-4">
            <div class="relative mx-auto w-28 h-24 flex items-center justify-center" aria-hidden="true">
                {{-- Ambient blue glow behind gears --}}
                <div class="absolute w-24 h-24 rounded-full bg-[#2563EB]/25 blur-xl"></div>

                {{-- Large Precision Sprocket / Motorcycle Gear (Clockwise) --}}
                <svg viewBox="0 0 100 100" class="w-20 h-20 -mr-3 text-[#38BDF8] gear-spin-cw drop-shadow-[0_0_10px_rgba(56,189,248,0.45)]">
                    <path fill="currentColor" d="M44 4h12l2.2 10.6c2.7.7 5.3 1.8 7.7 3.2l9.1-6 8.5 8.5-6 9.1c1.4 2.4 2.5 5 3.2 7.7L91.3 40v12l-10.6 2.2c-.7 2.7-1.8 5.3-3.2 7.7l6 9.1-8.5 8.5-9.1-6c-2.4 1.4-5 2.5-7.7 3.2L56 87.3H44l-2.2-10.6c-2.7-.7-5.3-1.8-7.7-3.2l-9.1 6-8.5-8.5 6-9.1c-1.4-2.4-2.5-5-3.2-7.7L8.7 52V40l10.6-2.2c.7-2.7 1.8-5.3 3.2-7.7l-6-9.1 8.5-8.5 9.1 6c2.4-1.4 5-2.5 7.7-3.2L44 4zm6 24c-9.9 0-18 8.1-18 18s8.1 18 18 18 18-8.1 18-18-8.1-18-18-18zm0 9c5 0 9 4 9 9s-4 9-9 9-9-4-9-9 4-9 9-9z"/>
                </svg>

                {{-- Meshed Secondary Pinion Gear (Counter-Clockwise) --}}
                <svg viewBox="0 0 100 100" class="w-12 h-12 -ml-1 mt-8 text-[#60A5FA] gear-spin-ccw drop-shadow-[0_0_8px_rgba(37,99,235,0.55)]">
                    <path fill="currentColor" d="M43 6h14l2.8 11.4c3.1 1 6 2.5 8.5 4.5l10.6-5.2 9.9 9.9-5.2 10.6c2 2.5 3.5 5.4 4.5 8.5L99.5 48v14l-11.4 2.8c-1 3.1-2.5 6-4.5 8.5l5.2 10.6-9.9 9.9-10.6-5.2c-2.5 2-5.4 3.5-8.5 4.5L57 104H43l-2.8-11.4c-3.1-1-6-2.5-8.5-4.5l-10.6 5.2-9.9-9.9 5.2-10.6c-2-2.5-3.5-5.4-4.5-8.5L.5 62V48l11.4-2.8c1-3.1 2.5-6 4.5-8.5l-5.2-10.6 9.9-9.9 10.6 5.2c2.5-2 5.4-3.5 8.5-4.5L43 6zm7 31c-10 0-18 8-18 18s8 18 18 18 18-8 18-18-8-18-18-18z"/>
                </svg>
            </div>

            <div class="space-y-1">
                <p @if($textId) id="{{ $textId }}" @endif class="text-sm font-bold text-white tracking-tight">
                    {{ $message }}
                </p>
                <p class="text-xs text-slate-300">{{ $submessage }}</p>
            </div>

            <div class="h-1.5 w-full rounded-full bg-white/10 overflow-hidden">
                <div class="h-full w-1/2 rounded-full bg-gradient-to-r from-[#2563EB] via-[#38BDF8] to-[#2563EB] gear-progress-bar"></div>
            </div>
        </div>
    </div>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }} role="status">
        <svg viewBox="0 0 100 100" class="w-4 h-4 text-current gear-spin-cw shrink-0" aria-hidden="true">
            <path fill="currentColor" d="M44 4h12l2.2 10.6c2.7.7 5.3 1.8 7.7 3.2l9.1-6 8.5 8.5-6 9.1c1.4 2.4 2.5 5 3.2 7.7L91.3 40v12l-10.6 2.2c-.7 2.7-1.8 5.3-3.2 7.7l6 9.1-8.5 8.5-9.1-6c-2.4 1.4-5 2.5-7.7 3.2L56 87.3H44l-2.2-10.6c-2.7-.7-5.3-1.8-7.7-3.2l-9.1 6-8.5-8.5 6-9.1c-1.4-2.4-2.5-5-3.2-7.7L8.7 52V40l10.6-2.2c.7-2.7 1.8-5.3 3.2-7.7l-6-9.1 8.5-8.5 9.1 6c2.4-1.4 5-2.5 7.7-3.2L44 4zm6 24c-9.9 0-18 8.1-18 18s8.1 18 18 18 18-8.1 18-18-8.1-18-18-18z"/>
        </svg>
        <span>{{ $message }}</span>
    </span>
@endif
