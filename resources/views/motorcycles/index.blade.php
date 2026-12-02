@extends('layouts.app', ['title' => 'Motor Saya', 'header' => 'Garasi / Motor Saya'])

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-sm text-[#64748B]">Kelola seluruh sepeda motor Anda dan pilih motor aktif untuk diagnosis &amp; pemantauan perawatan.</p>
        </div>
        <a href="{{ route('motorcycles.create') }}" class="btn-primary shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Tambah Motor
        </a>
    </div>

    @if($motorcycles->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-blue-50 text-[#2563EB] flex items-center justify-center mb-4">
                <i data-lucide="bike" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-[#14213D]">Belum Ada Motor di Garasi</h2>
            <p class="text-sm text-[#64748B] max-w-md mx-auto mt-1">
                Daftarkan motor pertama Anda untuk mulai mencatat odometer, oli, servis, pengingat, serta menjalankan diagnosis sistem pakar.
            </p>
            <a href="{{ route('motorcycles.create') }}" class="btn-primary mt-5">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Daftarkan Motor Pertama
            </a>
        </div>
    @else
        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($motorcycles as $moto)
                <article class="md-card md-card-interactive overflow-hidden flex flex-col {{ $moto->is_active ? 'ring-2 ring-[#2563EB]' : '' }}">
                    <div class="h-40 bg-gradient-to-br from-[#14213D] to-[#1E2E52] relative flex items-center justify-center overflow-hidden">
                        @if($moto->photo_path)
                            <img
                                src="{{ route('files.show', ['type' => 'motorcycle', 'id' => $moto->id]) }}"
                                alt="Foto {{ $moto->display_name }}"
                                class="w-full h-full object-cover"
                            >
                        @else
                            <i data-lucide="bike" class="w-14 h-14 text-slate-400/60"></i>
                        @endif

                        @if($moto->is_active)
                            <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#2563EB] text-white text-xs font-semibold shadow-sm">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                Motor Aktif
                            </span>
                        @endif
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-bold text-base text-[#14213D]">{{ $moto->brand }} {{ $moto->model }}</h2>
                                <p class="text-xs text-[#64748B] mt-0.5">
                                    {{ $moto->year ?? 'Tahun tidak diisi' }}
                                    @if($moto->plate_no) &bull; <span class="font-semibold text-[#14213D]">{{ $moto->plate_no }}</span> @endif
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 p-3 rounded-xl bg-[#F5F7FB] flex items-center justify-between">
                            <span class="text-xs text-[#64748B]">Odometer Terakhir</span>
                            <span class="font-bold text-sm text-[#14213D] tabular-nums">{{ number_format($moto->last_odometer_km, 0, ',', '.') }} km</span>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="p-2 rounded-lg border border-slate-100">
                                <div class="font-bold text-[#14213D] tabular-nums">{{ $moto->diagnoses_count }}</div>
                                <div class="text-[#64748B]">Diagnosis</div>
                            </div>
                            <div class="p-2 rounded-lg border border-slate-100">
                                <div class="font-bold text-[#14213D] tabular-nums">{{ $moto->oil_changes_count }}</div>
                                <div class="text-[#64748B]">Ganti Oli</div>
                            </div>
                            <div class="p-2 rounded-lg border border-slate-100">
                                <div class="font-bold text-[#14213D] tabular-nums">{{ $moto->service_records_count }}</div>
                                <div class="text-[#64748B]">Servis</div>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2">
                            <a href="{{ route('motorcycles.show', $moto) }}" class="btn-secondary flex-1 text-xs py-2">Detail</a>
                            @if(! $moto->is_active)
                                <form method="POST" action="{{ route('motorcycles.activate', $moto) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-primary w-full text-xs py-2">Jadikan Aktif</button>
                                </form>
                            @endif
                            <a href="{{ route('motorcycles.edit', $moto) }}" class="p-2 rounded-lg border border-slate-200 text-[#64748B] hover:text-[#14213D] hover:bg-slate-50" aria-label="Edit {{ $moto->display_name }}">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
