@extends('layouts.app', ['title' => 'Reminder Perawatan', 'header' => 'Pengingat Perawatan Motor'])

@section('content')
    @if($motorcycles->isEmpty())
        <div class="md-card p-10 text-center">
            <h2 class="font-bold text-[#14213D]">Belum Ada Motor</h2>
            <p class="text-sm text-[#64748B] mt-1">Tambahkan motor terlebih dahulu untuk membuat pengingat perawatan.</p>
            <a href="{{ route('motorcycles.create') }}" class="btn-primary mt-4">Tambah Motor</a>
        </div>
    @else
        <div class="grid lg:grid-cols-12 gap-6">
            {{-- Create Reminder Form --}}
            <section class="lg:col-span-5 md-card p-6 h-fit" x-data="{ reminderType: '{{ old('reminder_type', 'both') }}', title: @js(old('title', '')) }">
                <h2 class="font-bold text-[#14213D] mb-1">Buat Pengingat Baru</h2>
                <p class="text-xs text-[#64748B] mb-4">Untuk mode Tanggal &amp; Kilometer sekaligus, pengingat aktif saat salah satu batas tercapai lebih dahulu (BR-011).</p>

                <div class="flex flex-wrap gap-1.5 mb-4">
                    @foreach(['Penggantian Oli Mesin', 'Servis CVT', 'Pemeriksaan Busi', 'Pemeriksaan Rem', 'Penggantian Coolant'] as $preset)
                        <button type="button" @click="title = '{{ $preset }}'" class="px-2.5 py-1 rounded-lg bg-[#F5F7FB] hover:bg-blue-50 hover:text-[#2563EB] text-xs font-medium text-[#14213D] border border-slate-200 cursor-pointer">
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('reminders.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="motorcycle_id" class="block text-sm font-semibold text-[#14213D] mb-1">Motor *</label>
                        <select id="motorcycle_id" name="motorcycle_id" required class="md-input">
                            @foreach($motorcycles as $moto)
                                <option value="{{ $moto->id }}" @selected(old('motorcycle_id', $selectedMotorcycleId) == $moto->id)>
                                    {{ $moto->brand }} {{ $moto->model }} ({{ number_format($moto->last_odometer_km, 0, ',', '.') }} km)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="title" class="block text-sm font-semibold text-[#14213D] mb-1">Judul Pengingat *</label>
                        <input id="title" name="title" type="text" x-model="title" required class="md-input" placeholder="Contoh: Servis CVT Rutin">
                        @error('title') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reminder_type" class="block text-sm font-semibold text-[#14213D] mb-1">Jenis Pemicu *</label>
                        <select id="reminder_type" name="reminder_type" x-model="reminderType" required class="md-input">
                            <option value="both">Kombinasi Tanggal &amp; Kilometer (Mana Tercapai Duluan)</option>
                            <option value="date">Berdasarkan Tanggal</option>
                            <option value="kilometer">Berdasarkan Kilometer</option>
                        </select>
                    </div>

                    <div x-show="reminderType === 'date' || reminderType === 'both'" class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="target_date" class="block text-xs font-semibold text-[#14213D] mb-1">Tanggal Target *</label>
                            <input id="target_date" name="target_date" type="date" value="{{ old('target_date') }}" class="md-input">
                            @error('target_date') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lead_days" class="block text-xs font-semibold text-[#14213D] mb-1">Ingatkan H- (Hari)</label>
                            <input id="lead_days" name="lead_days" type="number" min="0" value="{{ old('lead_days', 7) }}" class="md-input tabular-nums">
                        </div>
                    </div>

                    <div x-show="reminderType === 'kilometer' || reminderType === 'both'" class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="target_km" class="block text-xs font-semibold text-[#14213D] mb-1">Target Kilometer *</label>
                            <input id="target_km" name="target_km" type="number" min="1" value="{{ old('target_km') }}" class="md-input tabular-nums" placeholder="Contoh: 10000">
                            @error('target_km') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="lead_km" class="block text-xs font-semibold text-[#14213D] mb-1">Ingatkan Sisa (km)</label>
                            <input id="lead_km" name="lead_km" type="number" min="0" value="{{ old('lead_km', 300) }}" class="md-input tabular-nums">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        <i data-lucide="bell-plus" class="w-4 h-4"></i>
                        Simpan Pengingat
                    </button>
                </form>
            </section>

            {{-- Reminders List --}}
            <section class="lg:col-span-7 space-y-4">
                <form method="GET" action="{{ route('reminders.index') }}" class="flex items-center gap-2">
                    <label for="filter_moto" class="text-xs font-semibold text-[#64748B]">Filter Motor:</label>
                    <select id="filter_moto" name="motorcycle_id" onchange="this.form.submit()" class="md-input py-1.5 w-auto">
                        @foreach($motorcycles as $moto)
                            <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>
                                {{ $moto->brand }} {{ $moto->model }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <div class="space-y-3">
                    @forelse($reminders as $rem)
                        @php
                            $badgeMap = [
                                'overdue' => ['bg-red-100 text-red-800', 'Terlambat (Overdue)', 'alert-octagon'],
                                'due' => ['bg-red-100 text-red-800', 'Jatuh Tempo (Due)', 'bell-ring'],
                                'upcoming' => ['bg-amber-100 text-amber-800', 'Mendekati Target', 'clock'],
                                'active' => ['bg-blue-100 text-blue-800', 'Aktif Terjadwal', 'calendar-check'],
                                'completed' => ['bg-green-100 text-green-800', 'Selesai', 'check-circle-2'],
                                'dismissed' => ['bg-slate-100 text-slate-600', 'Dinonaktifkan', 'bell-off'],
                            ];
                            [$badgeClass, $badgeText, $badgeIcon] = $badgeMap[$rem->status] ?? ['bg-slate-100 text-slate-700', $rem->status, 'bell'];
                        @endphp
                        <article class="md-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ in_array($rem->status, ['overdue', 'due']) ? 'border-red-300' : '' }}">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-[#14213D]">{{ $rem->title }}</h3>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        <i data-lucide="{{ $badgeIcon }}" class="w-3 h-3"></i>
                                        {{ $badgeText }}
                                    </span>
                                </div>
                                <div class="text-xs text-[#64748B] flex flex-wrap items-center gap-2">
                                    <span>{{ $rem->motorcycle?->display_name }}</span>
                                    @if($rem->target_date)
                                        <span>&bull;</span>
                                        <span>Target tanggal: <strong class="text-[#14213D]">{{ $rem->target_date->format('d M Y') }}</strong></span>
                                    @endif
                                    @if($rem->target_km)
                                        <span>&bull;</span>
                                        <span class="tabular-nums">Target KM: <strong class="text-[#14213D]">{{ number_format($rem->target_km, 0, ',', '.') }} km</strong> (saat ini {{ number_format($rem->motorcycle?->last_odometer_km ?? 0, 0, ',', '.') }} km)</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if(! in_array($rem->status, ['completed', 'dismissed']))
                                    <form method="POST" action="{{ route('reminders.complete', $rem) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-secondary text-xs py-1.5 px-3 text-[#16A34A] border-green-300">Selesai</button>
                                    </form>
                                    <form method="POST" action="{{ route('reminders.dismiss', $rem) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-secondary text-xs py-1.5 px-3">Abaikan</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('reminders.destroy', $rem) }}" onsubmit="return confirm('Hapus pengingat ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-lg text-[#DC2626] hover:bg-red-50 cursor-pointer" aria-label="Hapus reminder">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <div class="md-card p-8 text-center text-sm text-[#64748B]">Belum ada pengingat perawatan untuk motor ini.</div>
                    @endforelse
                </div>

                <div>{{ $reminders->links() }}</div>
            </section>
        </div>
    @endif
@endsection
