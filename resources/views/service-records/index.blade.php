@extends('layouts.app', ['title' => 'Riwayat Servis', 'header' => 'Riwayat Servis & Perbaikan'])

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('service-records.index') }}" class="flex items-center gap-2">
            <label for="motorcycle_id" class="text-xs font-semibold text-[#64748B]">Filter Motor:</label>
            <select id="motorcycle_id" name="motorcycle_id" onchange="this.form.submit()" class="md-input py-2 w-auto min-w-52">
                @foreach($motorcycles as $moto)
                    <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>
                        {{ $moto->brand }} {{ $moto->model }} {{ $moto->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('service-records.create', ['motorcycle_id' => $selectedMotorcycleId]) }}" class="btn-primary shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Catat Servis / Perbaikan
        </a>
    </div>

    @if($records->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-blue-50 text-[#2563EB] flex items-center justify-center mb-3">
                <i data-lucide="wrench" class="w-6 h-6"></i>
            </div>
            <h2 class="font-bold text-[#14213D]">Belum Ada Catatan Servis</h2>
            <p class="text-sm text-[#64748B] mt-1">Dokumentasikan servis berkala atau perbaikan pasca-diagnosis lengkap dengan biaya dan bukti nota.</p>
            <a href="{{ route('service-records.create') }}" class="btn-primary mt-4">Tambah Catatan Servis</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($records as $rec)
                <article class="md-card p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-[#14213D]">{{ $rec->service_type }}</span>
                            @if($rec->component_name)
                                <span class="text-xs text-[#64748B]">&bull; {{ $rec->component_name }}</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase
                                {{ $rec->status === 'completed' ? 'bg-green-100 text-green-800' : ($rec->status === 'cancelled' ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800') }}">
                                {{ str_replace('_', ' ', $rec->status) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold
                                {{ $rec->verification_status === 'mechanic_confirmed' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $rec->verification_status === 'mechanic_confirmed' ? 'Dikonfirmasi Mekanik' : 'Catatan Pengguna' }}
                            </span>
                        </div>

                        <div class="text-xs text-[#64748B] flex flex-wrap items-center gap-2">
                            <span>{{ $rec->motorcycle?->display_name }}</span>
                            <span>&bull;</span>
                            <span>{{ $rec->service_date->format('d M Y') }}</span>
                            @if($rec->odometer_km !== null)
                                <span>&bull;</span>
                                <span class="tabular-nums">{{ number_format($rec->odometer_km, 0, ',', '.') }} km</span>
                            @endif
                            @if($rec->damage)
                                <span>&bull;</span>
                                <span class="text-[#2563EB] font-semibold">{{ $rec->damage->code }} {{ $rec->damage->name }}</span>
                            @endif
                        </div>

                        @if($rec->description)
                            <p class="text-sm text-[#14213D]">{{ $rec->description }}</p>
                        @endif

                        @if($rec->proof_photo_path)
                            <a href="{{ route('files.show', ['type' => 'service', 'id' => $rec->id]) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-[#2563EB] hover:underline">
                                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                Lihat Foto Bukti / Nota
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                            <div class="text-xs text-[#64748B]">Biaya</div>
                            <div class="font-extrabold text-[#14213D] tabular-nums">Rp {{ number_format((float) $rec->cost, 0, ',', '.') }}</div>
                        </div>
                        <a href="{{ route('service-records.edit', $rec) }}" class="btn-secondary text-xs py-1.5 px-3">Edit</a>
                        <form method="POST" action="{{ route('service-records.destroy', $rec) }}" onsubmit="return confirm('Hapus catatan servis ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-[#DC2626] hover:bg-red-50 cursor-pointer" aria-label="Hapus servis">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $records->links() }}</div>
    @endif
@endsection
