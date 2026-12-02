@extends('layouts.app', ['title' => 'Riwayat Diagnosis', 'header' => 'Riwayat Diagnosis Motor'])

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('diagnoses.index') }}" class="flex items-center gap-2">
            <label for="motorcycle_id" class="text-xs font-semibold text-[#64748B]">Filter Motor:</label>
            <select id="motorcycle_id" name="motorcycle_id" onchange="this.form.submit()" class="md-input py-2 w-auto min-w-52">
                @foreach($motorcycles as $moto)
                    <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>
                        {{ $moto->brand }} {{ $moto->model }} {{ $moto->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('diagnoses.create') }}" class="btn-primary shrink-0">
            <i data-lucide="stethoscope" class="w-4 h-4"></i>
            Diagnosis Baru
        </a>
    </div>

    @if($diagnoses->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-blue-50 text-[#2563EB] flex items-center justify-center mb-3">
                <i data-lucide="clipboard-list" class="w-6 h-6"></i>
            </div>
            <h2 class="font-bold text-[#14213D]">Belum Ada Riwayat Diagnosis</h2>
            <p class="text-sm text-[#64748B] mt-1">Mulai sesi diagnosis gejala pertama untuk motor ini.</p>
            <a href="{{ route('diagnoses.create') }}" class="btn-primary mt-4">Mulai Diagnosis</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($diagnoses as $diag)
                <a href="{{ route('diagnoses.show', $diag) }}" class="block md-card md-card-interactive p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-[#64748B]">
                                <span class="font-bold text-[#14213D]">{{ $diag->motorcycle?->display_name }}</span>
                                <span>&bull;</span>
                                <span>{{ $diag->diagnosis_date->format('d M Y, H:i') }}</span>
                                @if($diag->km_at_diagnosis)
                                    <span>&bull;</span>
                                    <span class="tabular-nums">{{ number_format($diag->km_at_diagnosis, 0, ',', '.') }} km</span>
                                @endif
                            </div>
                            <p class="font-semibold text-[#14213D]">{{ $diag->complaint }}</p>
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @forelse($diag->results->unique('damage_id') as $r)
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#2563EB] text-xs font-semibold">
                                        {{ $r->damage?->code }} — {{ $r->damage?->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-[#64748B]">Tidak ada rule cocok / gagal</span>
                                @endforelse
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase shrink-0
                            {{ $diag->status === 'completed' ? 'bg-green-100 text-green-800' :
                               ($diag->status === 'referred' ? 'bg-orange-100 text-orange-800 border border-orange-300' :
                               ($diag->status === 'no_match' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700')) }}">
                            {{ $diag->status_label }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $diagnoses->links() }}
        </div>
    @endif
@endsection
