@extends('layouts.app', ['title' => 'Penggantian Oli', 'header' => 'Manajemen & Monitoring Oli'])

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('oil-changes.index') }}" class="flex items-center gap-2">
            <label for="motorcycle_id" class="text-xs font-semibold text-[#64748B]">Filter Motor:</label>
            <select id="motorcycle_id" name="motorcycle_id" onchange="this.form.submit()" class="md-input py-2 w-auto min-w-52">
                @foreach($motorcycles as $moto)
                    <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>
                        {{ $moto->brand }} {{ $moto->model }} {{ $moto->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('oil-changes.create', ['motorcycle_id' => $selectedMotorcycleId]) }}" class="btn-primary shrink-0">
            <i data-lucide="droplets" class="w-4 h-4"></i>
            Catat Ganti Oli
        </a>
    </div>

    {{-- Live Oil Monitoring Card --}}
    @if($monitoring)
        <section class="glass-dark-panel rounded-2xl p-6 text-white mb-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-wider text-blue-300 font-semibold">Oli Terakhir Digunakan</p>
                    <h2 class="text-xl font-extrabold mt-0.5">
                        {{ $monitoring['brand'] }} {{ $monitoring['product_name'] }}
                        @if($monitoring['viscosity'])
                            <span class="text-blue-300 font-semibold text-base">({{ $monitoring['viscosity'] }})</span>
                        @endif
                    </h2>
                    <p class="text-xs text-slate-300 mt-0.5">Diganti pada {{ $monitoring['change_date']->format('d M Y') }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                    {{ $monitoring['status'] === 'due' ? 'bg-red-500/25 text-red-200 border border-red-400/40' :
                       ($monitoring['status'] === 'upcoming' ? 'bg-amber-500/25 text-amber-200 border border-amber-400/40' : 'bg-green-500/20 text-green-200 border border-green-400/30') }}">
                    {{ $monitoring['status'] === 'due' ? 'Waktunya Ganti Oli' : ($monitoring['status'] === 'upcoming' ? 'Mendekati Target' : 'Kondisi Normal') }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
                <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[11px] text-slate-300">KM Ganti</div>
                    <div class="font-bold tabular-nums mt-0.5">{{ number_format($monitoring['replaced_at_km'], 0, ',', '.') }} km</div>
                </div>
                <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[11px] text-slate-300">KM Sekarang</div>
                    <div class="font-bold tabular-nums mt-0.5">{{ number_format($monitoring['current_km'], 0, ',', '.') }} km</div>
                </div>
                <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[11px] text-slate-300">Sudah Ditempuh</div>
                    <div class="font-bold text-blue-300 tabular-nums mt-0.5">{{ number_format($monitoring['distance_used_km'], 0, ',', '.') }} km</div>
                </div>
                <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[11px] text-slate-300">Target Berikutnya</div>
                    <div class="font-bold tabular-nums mt-0.5">
                        {{ $monitoring['next_target_km'] !== null ? number_format($monitoring['next_target_km'], 0, ',', '.') . ' km' : '-' }}
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                    <div class="text-[11px] text-slate-300">Sisa Jarak</div>
                    <div class="font-bold tabular-nums mt-0.5 {{ ($monitoring['remaining_km'] ?? 1) <= 0 ? 'text-red-300' : 'text-emerald-300' }}">
                        @if($monitoring['remaining_km'] === null)
                            -
                        @elseif($monitoring['remaining_km'] < 0)
                            Lewat {{ number_format(abs($monitoring['remaining_km']), 0, ',', '.') }} km
                        @else
                            {{ number_format($monitoring['remaining_km'], 0, ',', '.') }} km
                        @endif
                    </div>
                </div>
            </div>

            @if($monitoring['usage_percent'] !== null)
                <div>
                    <div class="flex justify-between text-xs text-slate-300 mb-1">
                        <span>Progres Pemakaian Oli</span>
                        <span class="tabular-nums font-semibold">{{ $monitoring['usage_percent'] }}%</span>
                    </div>
                    <div class="h-2 rounded-full bg-white/15 overflow-hidden">
                        <div
                            class="h-full rounded-full {{ $monitoring['usage_percent'] >= 100 ? 'bg-[#DC2626]' : ($monitoring['usage_percent'] >= 80 ? 'bg-[#F59E0B]' : 'bg-[#2563EB]') }}"
                            style="width: {{ $monitoring['usage_percent'] }}%"
                        ></div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    @if($oilChanges->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-blue-50 text-[#2563EB] flex items-center justify-center mb-3">
                <i data-lucide="droplets" class="w-6 h-6"></i>
            </div>
            <h2 class="font-bold text-[#14213D]">Belum Ada Riwayat Penggantian Oli</h2>
            <p class="text-sm text-[#64748B] mt-1">Catat merek oli, viskositas, harga, foto botol oli, foto odometer, dan target penggantian berikutnya.</p>
            <a href="{{ route('oil-changes.create') }}" class="btn-primary mt-4">Catat Penggantian Oli</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($oilChanges as $oil)
                <article class="md-card p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        @if($oil->oil_photo_path)
                            <a href="{{ route('files.show', ['type' => 'oil', 'id' => $oil->id, 'field' => 'oil']) }}" target="_blank" class="shrink-0">
                                <img src="{{ route('files.show', ['type' => 'oil', 'id' => $oil->id, 'field' => 'oil']) }}" alt="Foto oli {{ $oil->brand }}" class="w-16 h-16 rounded-xl object-cover border border-slate-200">
                            </a>
                        @else
                            <div class="w-16 h-16 rounded-xl bg-amber-50 text-[#F59E0B] flex items-center justify-center shrink-0">
                                <i data-lucide="droplets" class="w-7 h-7"></i>
                            </div>
                        @endif

                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-[#14213D]">{{ $oil->brand }} {{ $oil->product_name }}</h3>
                                @if($oil->viscosity)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-xs font-semibold text-[#14213D]">{{ $oil->viscosity }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-[#64748B] flex flex-wrap items-center gap-2">
                                <span>{{ $oil->change_date->format('d M Y') }}</span>
                                <span>&bull;</span>
                                <span class="tabular-nums">KM ganti: {{ number_format($oil->odometer_km, 0, ',', '.') }} km</span>
                                @if($oil->next_target_km)
                                    <span>&bull;</span>
                                    <span class="tabular-nums text-[#2563EB] font-semibold">Target: {{ number_format($oil->next_target_km, 0, ',', '.') }} km</span>
                                @endif
                                @if($oil->next_target_date)
                                    <span>&bull;</span>
                                    <span>Target tgl: {{ $oil->next_target_date->format('d M Y') }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-3 text-xs pt-1">
                                @if($oil->odometerLog?->photo_path)
                                    <a href="{{ route('files.show', ['type' => 'odometer', 'id' => $oil->odometerLog->id]) }}" target="_blank" class="text-[#2563EB] font-semibold hover:underline">Foto Odometer</a>
                                @endif
                                @if($oil->receipt_path)
                                    <a href="{{ route('files.show', ['type' => 'oil', 'id' => $oil->id, 'field' => 'receipt']) }}" target="_blank" class="text-[#2563EB] font-semibold hover:underline">Foto Nota</a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                            <div class="text-xs text-[#64748B]">Harga</div>
                            <div class="font-extrabold text-[#14213D] tabular-nums">Rp {{ number_format((float) $oil->price, 0, ',', '.') }}</div>
                        </div>
                        <a href="{{ route('oil-changes.edit', $oil) }}" class="btn-secondary text-xs py-1.5 px-3">Edit</a>
                        <form method="POST" action="{{ route('oil-changes.destroy', $oil) }}" onsubmit="return confirm('Hapus catatan penggantian oli ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-[#DC2626] hover:bg-red-50 cursor-pointer" aria-label="Hapus oli">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $oilChanges->links() }}</div>
    @endif
@endsection
