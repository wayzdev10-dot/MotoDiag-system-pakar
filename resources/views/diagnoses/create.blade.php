@extends('layouts.app', ['title' => 'Mulai Diagnosis', 'header' => 'Diagnosis Wizard (Sistem Pakar)'])

@section('content')
    @if($motorcycles->isEmpty())
        <div class="md-card p-10 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-blue-50 text-[#2563EB] flex items-center justify-center mb-4">
                <i data-lucide="bike" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-[#14213D]">Tambahkan Motor Terlebih Dahulu</h2>
            <p class="text-sm text-[#64748B] max-w-md mx-auto mt-1">
                Setiap sesi diagnosis wajib terhubung ke motor agar riwayat kerusakan tidak tercampur antar-kendaraan.
            </p>
            <a href="{{ route('motorcycles.create') }}" class="btn-primary mt-5">Tambah Motor</a>
        </div>
    @elseif($symptoms->isEmpty())
        <div class="md-card p-10 text-center">
            <h2 class="text-lg font-bold text-[#14213D]">Belum Ada Gejala Aktif di Knowledge Base</h2>
            <p class="text-sm text-[#64748B] mt-1">Hubungi admin/pakar untuk menambahkan gejala dan aturan diagnosis tervalidasi.</p>
        </div>
    @else
        @php
            $symptomList = $symptoms->map(fn ($s) => [
                'code' => $s->code,
                'name' => $s->name,
                'question' => $s->question_text,
                'description' => $s->description,
            ])->values()->all();
            $motorMap = $motorcycles->mapWithKeys(fn ($m) => [$m->id => $m->last_odometer_km])->all();
        @endphp

        <div
            class="max-w-4xl mx-auto space-y-6"
            x-data="{
                step: 1,
                submitting: false,
                motorcycleId: '{{ old('motorcycle_id', $activeMotorcycle?->id ?? $motorcycles->first()->id) }}',
                complaint: @js(old('complaint', '')),
                kmAtDiagnosis: '{{ old('km_at_diagnosis', $activeMotorcycle?->last_odometer_km ?? $motorcycles->first()->last_odometer_km) }}',
                motorOdo: @js($motorMap),
                symptoms: @js($symptomList),
                answers: {},
                errorMsg: '',
                setAnswer(code, val) {
                    this.answers = { ...this.answers, [code]: val };
                    this.errorMsg = '';
                },
                answerEntries() {
                    return Object.entries(this.answers).map(([code, val]) => ({ code, val }));
                },
                answeredCount() {
                    return Object.keys(this.answers).length;
                },
                nextStep() {
                    this.errorMsg = '';
                    if (this.step === 1) {
                        if (!this.motorcycleId) { this.errorMsg = 'Pilih motor terlebih dahulu.'; return; }
                        if (!this.complaint || this.complaint.trim().length < 3) { this.errorMsg = 'Tuliskan keluhan utama minimal 3 karakter.'; return; }
                        this.step = 2;
                    } else if (this.step === 2) {
                        if (this.answeredCount() === 0) { this.errorMsg = 'Jawab minimal satu gejala sebelum meninjau diagnosis.'; return; }
                        this.step = 3;
                    }
                },
                prevStep() {
                    this.errorMsg = '';
                    if (this.step > 1) this.step--;
                },
                onMotorChange() {
                    if (this.motorOdo[this.motorcycleId] !== undefined) {
                        this.kmAtDiagnosis = this.motorOdo[this.motorcycleId];
                    }
                }
            }"
        >
            {{-- Dark Soft Automotive Hero Progress Banner --}}
            <div class="glass-dark-panel rounded-2xl p-6 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-blue-300 font-semibold">Forward Chaining Inference</p>
                        <h2 class="text-xl font-bold mt-0.5">Wizard Diagnosis Gejala Motor</h2>
                    </div>
                    <div class="text-xs text-slate-300 tabular-nums">
                        Langkah <span class="font-bold text-white" x-text="step"></span> dari 3
                    </div>
                </div>

                {{-- Progress Bar --}}
                <div class="mt-4 h-2 rounded-full bg-white/15 overflow-hidden">
                    <div
                        class="h-full bg-[#2563EB] transition-all duration-200 rounded-full"
                        :style="`width: ${(step / 3) * 100}%`"
                    ></div>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                    <div :class="step >= 1 ? 'text-white font-semibold' : 'text-slate-400'">1. Motor &amp; Keluhan</div>
                    <div :class="step >= 2 ? 'text-white font-semibold' : 'text-slate-400'">2. Jawaban Gejala</div>
                    <div :class="step >= 3 ? 'text-white font-semibold' : 'text-slate-400'">3. Tinjau &amp; Proses</div>
                </div>
            </div>

            <div x-show="errorMsg" style="display: none;" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                <span x-text="errorMsg"></span>
            </div>

            @if($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('diagnoses.store') }}"
                data-loader-message="Mesin Forward Chaining Python sedang menganalisis gejala motor Anda..."
                @submit="submitting = true"
            >
                @csrf

                {{-- STEP 1: MOTOR & COMPLAINT --}}
                <section x-show="step === 1" class="md-card p-6 space-y-5">
                    <div>
                        <h3 class="font-bold text-[#14213D] text-base">Langkah 1: Pilih Motor &amp; Jelaskan Keluhan</h3>
                        <p class="text-xs text-[#64748B] mt-0.5">Pilih kendaraan yang mengalami gejala agar hasil dan pengecekan riwayat tepat sasaran.</p>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label for="motorcycle_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Motor yang Didiagnosis *</label>
                            <select id="motorcycle_id" name="motorcycle_id" x-model="motorcycleId" @change="onMotorChange()" required class="md-input">
                                @foreach($motorcycles as $moto)
                                    <option value="{{ $moto->id }}">
                                        {{ $moto->brand }} {{ $moto->model }} {{ $moto->plate_no ? "({$moto->plate_no})" : '' }} — {{ number_format($moto->last_odometer_km, 0, ',', '.') }} km
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="km_at_diagnosis" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kilometer Saat Ini</label>
                            <input id="km_at_diagnosis" name="km_at_diagnosis" type="number" min="0" x-model="kmAtDiagnosis" class="md-input tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="complaint" class="block text-sm font-semibold text-[#14213D] mb-1.5">Keluhan Utama *</label>
                        <textarea
                            id="complaint"
                            name="complaint"
                            rows="3"
                            x-model="complaint"
                            required
                            class="md-input"
                            placeholder="Contoh: Motor sulit dinyalakan sejak pagi hari, starter masih berputar normal..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end pt-3 border-t border-slate-100">
                        <button type="button" @click="nextStep()" class="btn-primary">
                            Lanjut ke Pertanyaan Gejala
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </section>

                {{-- STEP 2: SYMPTOMS --}}
                <section x-show="step === 2" style="display: none;" class="md-card p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-[#14213D] text-base">Langkah 2: Jawab Gejala yang Anda Amati</h3>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Pilih <strong>Ya</strong> jika yakin terjadi, <strong>Tidak</strong> jika yakin tidak terjadi, atau <strong>Tidak Tahu</strong> jika tidak dapat memastikan (tidak dianggap "Tidak"). Anda hanya perlu menjawab gejala yang relevan.
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-blue-50 text-[#2563EB] text-xs font-bold shrink-0 tabular-nums">
                            Dijawab: <span x-text="answeredCount()"></span> / <span x-text="symptoms.length"></span>
                        </span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="s in symptoms" :key="s.code">
                            <div class="p-4 rounded-xl border transition-colors" :class="answers[s.code] ? 'border-blue-200 bg-blue-50/30' : 'border-slate-200 bg-white'">
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 text-[#14213D]" x-text="s.code"></span>
                                            <span class="font-semibold text-sm text-[#14213D]" x-text="s.name"></span>
                                        </div>
                                        <p class="text-xs text-[#64748B]" x-text="s.question"></p>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="setAnswer(s.code, 'yes')"
                                            :class="answers[s.code] === 'yes' ? 'bg-[#16A34A] text-white border-[#16A34A]' : 'bg-white text-[#14213D] border-slate-200 hover:border-green-400'"
                                            class="px-3.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            Ya
                                        </button>
                                        <button
                                            type="button"
                                            @click="setAnswer(s.code, 'no')"
                                            :class="answers[s.code] === 'no' ? 'bg-[#DC2626] text-white border-[#DC2626]' : 'bg-white text-[#14213D] border-slate-200 hover:border-red-400'"
                                            class="px-3.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            Tidak
                                        </button>
                                        <button
                                            type="button"
                                            @click="setAnswer(s.code, 'unknown')"
                                            :class="answers[s.code] === 'unknown' ? 'bg-[#64748B] text-white border-[#64748B]' : 'bg-white text-[#64748B] border-slate-200 hover:border-slate-400'"
                                            class="px-3.5 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            Tidak Tahu
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        <button type="button" @click="prevStep()" class="btn-secondary">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            Sebelumnya
                        </button>
                        <button type="button" @click="nextStep()" class="btn-primary">
                            Tinjau Jawaban
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </section>

                {{-- STEP 3: REVIEW & SUBMIT --}}
                <section x-show="step === 3" style="display: none;" class="md-card p-6 space-y-5">
                    <div>
                        <h3 class="font-bold text-[#14213D] text-base">Langkah 3: Konfirmasi &amp; Jalankan Mesin Inferensi</h3>
                        <p class="text-xs text-[#64748B] mt-0.5">Periksa kembali jawaban Anda. Laravel akan mengirim fakta ini ke Python Forward Chaining Service.</p>
                    </div>

                    <div class="p-4 rounded-xl bg-[#F5F7FB] text-sm space-y-1">
                        <div><span class="text-[#64748B]">Keluhan:</span> <strong class="text-[#14213D]" x-text="complaint"></strong></div>
                        <div><span class="text-[#64748B]">Odometer:</span> <strong class="text-[#14213D] tabular-nums" x-text="`${kmAtDiagnosis || 0} km`"></strong></div>
                    </div>

                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                        <template x-for="(item, idx) in answerEntries()" :key="item.code">
                            <div class="px-4 py-2.5 flex items-center justify-between text-sm bg-white">
                                <div>
                                    <span class="font-mono font-bold text-xs text-[#14213D]" x-text="item.code"></span>
                                    <span class="text-xs text-[#64748B] ml-2" x-text="(symptoms.find(x => x.code === item.code) || {}).name"></span>
                                </div>
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase"
                                    :class="item.val === 'yes' ? 'bg-green-100 text-green-800' : (item.val === 'no' ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-700')"
                                    x-text="item.val === 'yes' ? 'YA' : (item.val === 'no' ? 'TIDAK' : 'TIDAK TAHU')"
                                ></span>
                                <input type="hidden" :name="`answers[${idx}][symptom_code]`" :value="item.code">
                                <input type="hidden" :name="`answers[${idx}][answer]`" :value="item.val">
                            </div>
                        </template>
                    </div>

                    <div class="rounded-xl border border-orange-300/90 bg-orange-50/90 p-3.5 text-xs text-orange-950 flex items-start gap-2.5">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-orange-500 shrink-0 mt-0.5"></i>
                        <span><strong class="text-orange-800">Disclaimer:</strong> {{ config('motordiag.disclaimer') }}</span>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        <button type="button" @click="prevStep()" class="btn-secondary" :disabled="submitting">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            Ubah Jawaban
                        </button>
                        <button type="submit" class="btn-primary" :disabled="submitting">
                            <span x-show="!submitting" class="inline-flex items-center gap-2">
                                <i data-lucide="cpu" class="w-4 h-4"></i>
                                Jalankan Diagnosis Sekarang
                            </span>
                            <span x-show="submitting" style="display: none;">
                                <x-gear-loader :overlay="false" message="Memproses di Engine Python..." />
                            </span>
                        </button>
                    </div>
                </section>
            </form>
        </div>
    @endif
@endsection
