@extends('layouts.app', ['title' => 'Hasil Diagnosis #' . $diagnosis->id, 'header' => 'Hasil Diagnosis Sistem Pakar'])

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('diagnoses.index', ['motorcycle_id' => $diagnosis->motorcycle_id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#52637A] hover:text-[#0F1A30] transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali ke Riwayat Diagnosis
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.print()" class="btn-secondary text-xs">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    Cetak Laporan
                </button>
                <a href="{{ route('service-records.create', ['motorcycle_id' => $diagnosis->motorcycle_id, 'diagnosis_id' => $diagnosis->id]) }}" class="btn-secondary text-xs">
                    <i data-lucide="wrench" class="w-4 h-4"></i>
                    Catat Perbaikan
                </a>
                <a href="{{ route('diagnoses.create') }}" class="btn-primary text-xs">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Diagnosis Baru
                </a>
            </div>
        </div>

        {{-- Safety Warning Banner (Orange High-Visibility, BR-014) --}}
        @if($safetyAlert)
            <div role="alert" class="rounded-2xl border-2 border-orange-500 bg-gradient-to-r from-orange-50/95 to-amber-50/90 backdrop-blur-md p-5 flex items-start gap-4 shadow-[0_12px_28px_-12px_rgba(234,88,12,0.35)]">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 text-white flex items-center justify-center shrink-0 shadow-md">
                    <i data-lucide="shield-alert" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="font-extrabold text-orange-700 text-base tracking-tight">PERINGATAN KESELAMATAN KENDARAAN</h2>
                    <p class="text-sm text-orange-950 mt-1 leading-relaxed">{{ $safetyAlert }}</p>
                </div>
            </div>
        @endif

        {{-- Summary Header Card --}}
        <section class="glass-dark-panel rounded-2xl p-6 text-white">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-blue-200">
                        <span class="font-semibold">Sesi #{{ $diagnosis->id }}</span>
                        <span>&bull;</span>
                        <span>{{ $diagnosis->diagnosis_date->format('d M Y, H:i') }}</span>
                        @if($diagnosis->km_at_diagnosis)
                            <span>&bull;</span>
                            <span class="tabular-nums">{{ number_format($diagnosis->km_at_diagnosis, 0, ',', '.') }} km</span>
                        @endif
                    </div>
                    <h2 class="text-xl font-extrabold">{{ $diagnosis->motorcycle?->display_name }}</h2>
                    <p class="text-sm text-slate-300">Keluhan: "{{ $diagnosis->complaint }}"</p>
                </div>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold uppercase shrink-0
                    {{ $diagnosis->status === 'completed' ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/35' :
                       ($diagnosis->status === 'referred' ? 'bg-orange-500/25 text-orange-200 border border-orange-400/45' :
                       ($diagnosis->status === 'no_match' ? 'bg-orange-500/20 text-orange-200 border border-orange-400/35' : 'bg-slate-500/30 text-slate-200')) }}">
                    Status: {{ $diagnosis->status_label }}
                </span>
            </div>
        </section>

        {{-- Inference Results --}}
        @if($diagnosis->status === 'failed')
            <div role="alert" class="rounded-2xl border border-orange-300 bg-orange-50/90 backdrop-blur-md p-6 flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-orange-500 text-white flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-orange-800">Proses Inferensi Gagal</h3>
                    <p class="text-sm text-orange-950 mt-1">Layanan Sistem Pakar Python sedang tidak tersedia saat sesi ini dijalankan. Jawaban gejala Anda tetap tersimpan dan sistem tidak membuat kesimpulan palsu.</p>
                </div>
            </div>
        @elseif(count($groupedResults) === 0)
            <div class="md-card p-8 text-center space-y-2.5">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-orange-500/15 border border-orange-400/30 text-orange-600 flex items-center justify-center">
                    <i data-lucide="search-x" class="w-6 h-6"></i>
                </div>
                <h3 class="font-bold text-lg text-[#0F1A30]">Belum Ada Kesimpulan yang Cocok di Knowledge Base</h3>
                <p class="text-sm text-[#52637A] max-w-xl mx-auto leading-relaxed">
                    Berdasarkan gejala yang Anda jawab, belum ada aturan aktif dalam knowledge base yang seluruh kondisinya terpenuhi. Disarankan melakukan pemeriksaan langsung oleh mekanik kompeten.
                </p>
            </div>
        @else
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-[#0F1A30] text-base">Kemungkinan Kerusakan Teridentifikasi ({{ count($groupedResults) }})</h3>
                </div>

                @foreach($groupedResults as $res)
                    @php
                        $severityStyle = match ($res['severity']) {
                            'critical', 'high' => [
                                'bar' => 'from-orange-600 to-red-600',
                                'badge' => 'bg-orange-100 text-orange-800 border-orange-300',
                                'dot' => 'bg-orange-600',
                            ],
                            'medium' => [
                                'bar' => 'from-orange-400 to-amber-500',
                                'badge' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'dot' => 'bg-orange-500',
                            ],
                            default => [
                                'bar' => 'from-emerald-500 to-teal-500',
                                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'dot' => 'bg-emerald-500',
                            ],
                        };
                    @endphp

                    <article class="md-card relative overflow-hidden p-6 sm:p-7 space-y-6 {{ $res['is_high_risk'] ? 'ring-1 ring-orange-400/60' : '' }}">
                        {{-- Severity Accent Hairline --}}
                        <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $severityStyle['bar'] }}"></div>

                        {{-- Card Header --}}
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-slate-200/70">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-[#14213D] text-white tracking-wide shadow-xs">
                                        {{ $res['damage_code'] }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-500/10 border border-blue-500/20 text-xs font-semibold text-[#2563EB]">
                                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                                        {{ $res['system_category'] }}
                                    </span>
                                </div>
                                <h4 class="text-xl font-extrabold text-[#0F1A30] tracking-tight leading-snug">
                                    {{ $res['damage_name'] }}
                                </h4>
                                @if($res['description'])
                                    <p class="text-sm text-[#52637A] leading-relaxed max-w-3xl">
                                        {{ $res['description'] }}
                                    </p>
                                @endif
                            </div>

                            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-bold uppercase tracking-wide shrink-0 self-start {{ $severityStyle['badge'] }}">
                                <span class="w-2 h-2 rounded-full {{ $severityStyle['dot'] }}"></span>
                                Urgensi: {{ $res['severity'] }}
                            </span>
                        </div>

                        {{-- Symmetric 2-Column Causes & Safe Action --}}
                        <div class="grid md:grid-cols-2 gap-4">
                            <div class="rounded-xl bg-white/75 border border-slate-200/90 p-4 sm:p-5 flex flex-col gap-2 shadow-2xs">
                                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#52637A]">
                                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-[#14213D] flex items-center justify-center shrink-0">
                                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                    </div>
                                    Kemungkinan Penyebab
                                </div>
                                <p class="text-sm text-[#0F1A30] leading-relaxed">
                                    {{ $res['causes'] ?: 'Perlu pemeriksaan fisik lebih lanjut oleh mekanik.' }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-blue-50/75 border border-blue-200/80 p-4 sm:p-5 flex flex-col gap-2 shadow-2xs">
                                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#2563EB]">
                                    <div class="w-7 h-7 rounded-lg bg-blue-500/15 text-[#2563EB] flex items-center justify-center shrink-0">
                                        <i data-lucide="wrench" class="w-3.5 h-3.5"></i>
                                    </div>
                                    Saran Pemeriksaan Aman
                                </div>
                                <p class="text-sm text-[#0F1A30] leading-relaxed">
                                    {{ $res['recommended_action'] ?: 'Konsultasikan ke mekanik kompeten.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Symmetric 2-Column Evidence: Symptoms & Matched Rules --}}
                        <div class="grid md:grid-cols-2 gap-4 pt-1">
                            <div class="rounded-xl bg-white/60 border border-slate-200/80 p-4 space-y-3">
                                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#14213D]">
                                    <i data-lucide="list-checks" class="w-4 h-4 text-[#2563EB]"></i>
                                    Gejala Pendukung yang Cocok
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($res['matched_symptoms'] as $ms)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs text-[#0F1A30] shadow-2xs">
                                            <span class="font-mono font-bold text-[#2563EB]">{{ $ms['code'] }}</span>
                                            <span>{{ $ms['name'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $ms['answer'] === 'yes' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                                {{ $ms['answer'] }}
                                            </span>
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="rounded-xl bg-white/60 border border-slate-200/80 p-4 space-y-3">
                                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#14213D]">
                                    <i data-lucide="git-branch" class="w-4 h-4 text-[#2563EB]"></i>
                                    Rule Forward Chaining yang Terpenuhi
                                </div>
                                <ul class="space-y-2 text-xs">
                                    @foreach($res['matched_rules'] as $mr)
                                        <li class="p-2.5 rounded-lg bg-white border border-slate-200/90 text-[#52637A] leading-relaxed">
                                            <span class="font-mono font-bold text-[#14213D] mr-1">{{ $mr['code'] }}</span>
                                            <span>{{ $mr['explanation'] ?: $mr['name'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Related History Context Section (Populated by Phase 9 HistoryService) --}}
        @if(! empty($relatedHistory))
            <section class="rounded-2xl border border-orange-300/80 bg-orange-50/75 backdrop-blur-md p-6 space-y-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-orange-500/15 border border-orange-400/35 text-orange-600 flex items-center justify-center shrink-0">
                        <i data-lucide="history" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-orange-950">Riwayat Kerusakan Terkait Ditemukan (Konteks Motor Ini)</h3>
                        <p class="text-xs text-orange-900/85 mt-0.5">
                            Riwayat berikut berasal dari kendaraan yang sama sebagai informasi tambahan, <strong>bukan bukti bahwa kerusakan lama pasti kambuh</strong>.
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($relatedHistory as $item)
                        <div class="p-4 rounded-xl bg-white/85 border border-orange-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                        {{ $item['record_kind'] === 'service_record' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $item['context_label'] }}
                                    </span>
                                    <span class="text-xs text-[#52637A]">{{ $item['date'] }}</span>
                                </div>
                                <p class="font-semibold text-[#0F1A30]">{{ $item['component_or_damage'] }}</p>
                                @if(! empty($item['summary']))
                                    <p class="text-xs text-[#52637A]">{{ $item['summary'] }}</p>
                                @endif
                            </div>
                            <div class="text-xs text-right shrink-0">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-semibold text-[#14213D]">{{ $item['status_label'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- All Recorded Answers --}}
        <section class="md-card p-6">
            <h3 class="font-bold text-[#0F1A30] mb-3.5">Ringkasan Jawaban Gejala Anda</h3>
            <div class="grid sm:grid-cols-2 gap-2.5 text-xs">
                @foreach($diagnosis->details as $detail)
                    <div class="p-3 rounded-xl bg-white/75 border border-slate-200/80 flex items-center justify-between gap-2">
                        <span class="text-[#0F1A30]"><strong class="font-mono text-[#2563EB] mr-1">{{ $detail->symptom?->code }}</strong> {{ $detail->symptom?->name }}</span>
                        <span class="px-2.5 py-0.5 rounded-md font-bold uppercase shrink-0
                            {{ $detail->answer === 'yes' ? 'bg-emerald-100 text-emerald-800' : ($detail->answer === 'no' ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-700') }}">
                            {{ $detail->answer }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Orange Frosted Disclaimer Banner --}}
        <div role="note" class="rounded-2xl border border-orange-300/90 bg-gradient-to-r from-orange-50/90 to-amber-50/85 backdrop-blur-md p-4 sm:p-5 flex items-start gap-3.5 shadow-[0_8px_22px_-12px_rgba(234,88,12,0.28)]">
            <div class="w-9 h-9 rounded-xl bg-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </div>
            <div class="text-xs text-orange-950 leading-relaxed">
                <strong class="block text-orange-800 uppercase tracking-wider text-[11px] mb-0.5">Disclaimer</strong>
                <span>{{ config('motordiag.disclaimer') }}</span>
            </div>
        </div>
    </div>
@endsection
