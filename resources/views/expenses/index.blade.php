@extends('layouts.app', ['title' => 'Pengeluaran Perawatan', 'header' => 'Ringkasan Biaya Perawatan'])

@section('content')
    {{-- Filters --}}
    <form method="GET" action="{{ route('expenses.index') }}" class="md-card p-4 mb-6 grid sm:grid-cols-4 gap-3 items-end">
        <div>
            <label for="motorcycle_id" class="block text-xs font-semibold text-[#64748B] mb-1">Motor</label>
            <select id="motorcycle_id" name="motorcycle_id" class="md-input py-2">
                <option value="">Semua Motor</option>
                @foreach($motorcycles as $moto)
                    <option value="{{ $moto->id }}" @selected($selectedMotorcycleId === $moto->id)>{{ $moto->brand }} {{ $moto->model }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="block text-xs font-semibold text-[#64748B] mb-1">Dari Tanggal</label>
            <input id="from" name="from" type="date" value="{{ $fromDate }}" class="md-input py-2">
        </div>
        <div>
            <label for="to" class="block text-xs font-semibold text-[#64748B] mb-1">Sampai Tanggal</label>
            <input id="to" name="to" type="date" value="{{ $toDate }}" class="md-input py-2">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1 py-2">Terapkan</button>
            <a href="{{ route('expenses.index') }}" class="btn-secondary py-2 px-3">Reset</a>
        </div>
    </form>

    {{-- Summary Cards --}}
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="md-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#64748B]">Pengeluaran Bulan Ini</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center"><i data-lucide="calendar" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-2">Rp {{ number_format($summary['month_total'], 0, ',', '.') }}</div>
        </div>
        <div class="md-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#64748B]">Pengeluaran Tahun Ini</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-[#F59E0B] flex items-center justify-center"><i data-lucide="trending-up" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-2">Rp {{ number_format($summary['year_total'], 0, ',', '.') }}</div>
        </div>
        <div class="md-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-[#64748B]">Total Pengeluaran</span>
                <div class="w-8 h-8 rounded-lg bg-green-50 text-[#16A34A] flex items-center justify-center"><i data-lucide="wallet" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#14213D] tabular-nums mt-2">Rp {{ number_format($summary['all_time_total'], 0, ',', '.') }}</div>
            <p class="text-[11px] text-[#64748B] mt-1">
                Periode terpilih: Oli Rp {{ number_format($summary['oil_total'], 0, ',', '.') }} &bull; Servis Rp {{ number_format($summary['service_total'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Transactions --}}
    <section class="md-card overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-[#14213D]">Riwayat Transaksi Perawatan ({{ count($summary['transactions']) }})</h2>
            <span class="text-sm font-bold text-[#2563EB] tabular-nums">Subtotal Filter: Rp {{ number_format($summary['filtered_total'], 0, ',', '.') }}</span>
        </div>

        @if(empty($summary['transactions']))
            <div class="p-10 text-center text-sm text-[#64748B]">Belum ada transaksi pengeluaran perawatan pada periode ini.</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($summary['transactions'] as $tx)
                    <div class="p-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $tx['source'] === 'oil' ? 'bg-amber-50 text-[#F59E0B]' : 'bg-blue-50 text-[#2563EB]' }}">
                                <i data-lucide="{{ $tx['source'] === 'oil' ? 'droplets' : 'wrench' }}" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-[#14213D]">{{ $tx['title'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $tx['source'] === 'oil' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $tx['source_label'] }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#64748B]">{{ $tx['date_formatted'] }} &bull; {{ $tx['motorcycle_name'] }} &bull; {{ $tx['subtitle'] }}</p>
                            </div>
                        </div>
                        <div class="font-extrabold text-sm text-[#14213D] tabular-nums shrink-0">
                            Rp {{ number_format($tx['amount'], 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
