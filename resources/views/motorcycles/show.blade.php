@extends('layouts.app', ['title' => $motorcycle->display_name, 'header' => 'Detail Motor'])

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('motorcycles.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D]">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Garasi
        </a>
        <div class="flex items-center gap-2">
            @if(! $motorcycle->is_active)
                <form method="POST" action="{{ route('motorcycles.activate', $motorcycle) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-primary text-xs">Jadikan Motor Aktif</button>
                </form>
            @endif
            <a href="{{ route('motorcycles.edit', $motorcycle) }}" class="btn-secondary text-xs">
                <i data-lucide="pencil" class="w-4 h-4"></i>
                Edit
            </a>
            <form method="POST" action="{{ route('motorcycles.destroy', $motorcycle) }}" onsubmit="return confirm('Hapus motor ini dari daftar aktif?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger text-xs">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="md-card overflow-hidden">
            <div class="h-52 bg-gradient-to-br from-[#14213D] to-[#1E2E52] flex items-center justify-center relative">
                @if($motorcycle->photo_path)
                    <img src="{{ route('files.show', ['type' => 'motorcycle', 'id' => $motorcycle->id]) }}" alt="Foto {{ $motorcycle->display_name }}" class="w-full h-full object-cover">
                @else
                    <i data-lucide="bike" class="w-16 h-16 text-slate-400/60"></i>
                @endif
                @if($motorcycle->is_active)
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-[#2563EB] text-white text-xs font-semibold">Motor Aktif</span>
                @endif
            </div>
            <div class="p-5 space-y-3">
                <div>
                    <h2 class="text-xl font-extrabold text-[#14213D]">{{ $motorcycle->brand }} {{ $motorcycle->model }}</h2>
                    <p class="text-sm text-[#64748B]">{{ $motorcycle->year ?? '-' }} &bull; {{ $motorcycle->plate_no ?? 'Tanpa nomor polisi' }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#F5F7FB] flex items-center justify-between">
                    <span class="text-xs font-medium text-[#64748B]">Odometer Terakhir</span>
                    <span class="text-lg font-extrabold text-[#14213D] tabular-nums">{{ number_format($motorcycle->last_odometer_km, 0, ',', '.') }} km</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="md-card p-4">
                    <div class="text-xs text-[#64748B]">Diagnosis</div>
                    <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-1">{{ $motorcycle->diagnoses_count }}</div>
                </div>
                <div class="md-card p-4">
                    <div class="text-xs text-[#64748B]">Ganti Oli</div>
                    <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-1">{{ $motorcycle->oil_changes_count }}</div>
                </div>
                <div class="md-card p-4">
                    <div class="text-xs text-[#64748B]">Servis</div>
                    <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-1">{{ $motorcycle->service_records_count }}</div>
                </div>
                <div class="md-card p-4">
                    <div class="text-xs text-[#64748B]">Reminder</div>
                    <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-1">{{ $motorcycle->reminders_count }}</div>
                </div>
            </div>

            <x-garage-moto-3d
                :motorcycle-name="$motorcycle->display_name"
                :plate-no="$motorcycle->plate_no"
                :odometer-km="$motorcycle->last_odometer_km"
                height-class="h-64 sm:h-72"
            />

            <div class="md-card p-5">
                <h3 class="font-bold text-[#14213D] mb-3">Catatan Odometer Terbaru</h3>
                @if($recentOdometer->isEmpty())
                    <p class="text-sm text-[#64748B]">Belum ada log odometer tercatat.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($recentOdometer as $log)
                            <li class="py-2.5 flex items-center justify-between">
                                <div>
                                    <span class="font-bold tabular-nums">{{ number_format($log->reading_km, 0, ',', '.') }} km</span>
                                    <span class="text-xs text-[#64748B] ml-2">{{ $log->notes ?? ($log->input_source === 'photo_confirmed' ? 'Foto terkonfirmasi' : 'Input manual') }}</span>
                                </div>
                                <span class="text-xs text-[#64748B]">{{ $log->recorded_at->format('d M Y H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
