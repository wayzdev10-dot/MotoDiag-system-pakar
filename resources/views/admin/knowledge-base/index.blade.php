@extends('layouts.app', ['title' => 'Knowledge Base', 'header' => 'Manajemen Knowledge Base (Admin & Pakar)'])

@section('content')
    <div class="rounded-xl border border-blue-200 bg-blue-50/80 p-4 text-xs text-blue-950 flex items-start gap-3 mb-6">
        <i data-lucide="shield-check" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
        <div>
            <strong>Tata Kelola Sistem Pakar (BR-002):</strong> Hanya aturan (Rule) berstatus <strong>Approved</strong> dan <strong>Aktif</strong> dengan minimal 1 kondisi gejala yang dikirim ke mesin inferensi Python Forward Chaining.
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <p class="font-bold mb-1">Validasi gagal:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-data="{ activeTab: '{{ in_array($tab, ['rules', 'symptoms', 'damages'], true) ? $tab : 'rules' }}' }">
        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2 mb-6 border-b border-slate-200 pb-3" role="tablist">
            <button type="button" @click="activeTab = 'rules'" :class="activeTab === 'rules' ? 'bg-[#14213D] text-white' : 'bg-white text-[#64748B] border border-slate-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors cursor-pointer">
                Aturan IF-THEN ({{ $rules->count() }})
            </button>
            <button type="button" @click="activeTab = 'symptoms'" :class="activeTab === 'symptoms' ? 'bg-[#14213D] text-white' : 'bg-white text-[#64748B] border border-slate-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors cursor-pointer">
                Master Gejala ({{ $symptoms->count() }})
            </button>
            <button type="button" @click="activeTab = 'damages'" :class="activeTab === 'damages' ? 'bg-[#14213D] text-white' : 'bg-white text-[#64748B] border border-slate-200'" class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors cursor-pointer">
                Master Kerusakan ({{ $damages->count() }})
            </button>
        </div>

        {{-- TAB: RULES --}}
        <div x-show="activeTab === 'rules'" class="space-y-6">
            <section class="md-card p-6" x-data="{ conditions: [{ symptom_id: '', expected_answer: 'yes' }] }">
                <h2 class="font-bold text-base text-[#14213D] mb-4">Buat Rule Forward Chaining Baru</h2>
                <form method="POST" action="{{ route('admin.knowledge-base.rules.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kode Rule *</label>
                            <input name="code" type="text" required class="md-input uppercase" placeholder="R010">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Nama Rule *</label>
                            <input name="name" type="text" required class="md-input" placeholder="Deskripsi singkat aturan">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Prioritas Editorial</label>
                            <input name="priority" type="number" min="1" max="999" value="50" class="md-input tabular-nums">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kesimpulan Kerusakan (THEN) *</label>
                            <select name="damage_id" required class="md-input">
                                <option value="">-- Pilih Kerusakan --</option>
                                @foreach($damages as $d)
                                    <option value="{{ $d->id }}">{{ $d->code }} — {{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Referensi / Sumber Pakar</label>
                            <input name="expert_reference" type="text" class="md-input" placeholder="Nama mekanik / buku servis / catatan validasi">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-xs font-semibold text-[#14213D]">Kondisi Premis (Operator AND) *</label>
                            <button type="button" @click="conditions.push({ symptom_id: '', expected_answer: 'yes' })" class="text-xs font-semibold text-[#2563EB] hover:underline cursor-pointer">
                                + Tambah Kondisi
                            </button>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(cond, idx) in conditions" :key="idx">
                                <div class="flex flex-wrap sm:flex-nowrap gap-2 items-center">
                                    <select :name="`conditions[${idx}][symptom_id]`" x-model="cond.symptom_id" required class="md-input flex-1">
                                        <option value="">-- Pilih Gejala --</option>
                                        @foreach($symptoms as $s)
                                            <option value="{{ $s->id }}">{{ $s->code }} — {{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                    <select :name="`conditions[${idx}][expected_answer]`" x-model="cond.expected_answer" required class="md-input sm:w-36">
                                        <option value="yes">Harus: YA (yes)</option>
                                        <option value="no">Harus: TIDAK (no)</option>
                                    </select>
                                    <button type="button" x-show="conditions.length > 1" @click="conditions.splice(idx, 1)" class="p-2 rounded-lg text-[#DC2626] hover:bg-red-50 cursor-pointer" aria-label="Hapus kondisi">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Simpan Rule (Draft)</button>
                    </div>
                </form>
            </section>

            <section class="md-card overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="font-bold text-[#14213D]">Daftar Aturan Inferensi</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($rules as $rule)
                        <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-[#14213D] text-white text-xs font-bold">{{ $rule->code }}</span>
                                    <span class="font-bold text-sm text-[#14213D]">{{ $rule->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase
                                        {{ $rule->approval_status === 'approved' ? 'bg-green-100 text-green-800' : ($rule->approval_status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $rule->approval_status }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $rule->is_active ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $rule->is_active ? 'Aktif di Engine' : 'Nonaktif' }}
                                    </span>
                                </div>

                                <div class="text-xs text-[#64748B]">
                                    <strong>IF:</strong>
                                    @foreach($rule->ruleDetails as $idx => $rd)
                                        @if($idx > 0) <span class="font-bold text-[#14213D]">AND</span> @endif
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-[#14213D] font-mono">
                                            {{ $rd->symptom?->code }}={{ $rd->expected_answer }}
                                        </span>
                                    @endforeach
                                    <span class="mx-1 font-bold text-[#2563EB]">&rarr; THEN</span>
                                    <strong class="text-[#14213D]">{{ $rule->damage?->code }} ({{ $rule->damage?->name }})</strong>
                                </div>
                                @if($rule->expert_reference)
                                    <p class="text-[11px] text-[#64748B]">Referensi: {{ $rule->expert_reference }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($rule->approval_status !== 'approved')
                                    <form method="POST" action="{{ route('admin.knowledge-base.rules.approval', $rule) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="approval_status" value="approved">
                                        @if(! $rule->expert_reference)
                                            <input type="text" name="expert_reference" required placeholder="Referensi pakar" class="md-input py-1.5 text-xs w-40">
                                        @endif
                                        <button type="submit" class="btn-secondary text-xs py-1.5 text-[#16A34A] border-green-300">Setujui</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.knowledge-base.rules.toggle', $rule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $rule->is_active ? 0 : 1 }}">
                                    <button type="submit" class="btn-secondary text-xs py-1.5">
                                        {{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.knowledge-base.rules.destroy', $rule) }}" onsubmit="return confirm('Hapus rule ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-lg text-[#DC2626] hover:bg-red-50 cursor-pointer" aria-label="Hapus rule">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-sm text-[#64748B]">Belum ada rule di knowledge base.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- TAB: SYMPTOMS --}}
        <div x-show="activeTab === 'symptoms'" style="display: none;" class="space-y-6">
            <section class="md-card p-6">
                <h2 class="font-bold text-base text-[#14213D] mb-4">Tambah Gejala Baru</h2>
                <form method="POST" action="{{ route('admin.knowledge-base.symptoms.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kode Gejala *</label>
                            <input name="code" type="text" required class="md-input uppercase" placeholder="G011">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Nama Gejala *</label>
                            <input name="name" type="text" required class="md-input" placeholder="Contoh: Bau bahan bakar menyengat">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#14213D] mb-1">Pertanyaan untuk Pengguna *</label>
                        <input name="question_text" type="text" required class="md-input" placeholder="Apakah tercium bau bensin menyengat di sekitar mesin?">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#14213D] mb-1">Deskripsi</label>
                        <textarea name="description" rows="2" class="md-input"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Simpan Gejala</button>
                    </div>
                </form>
            </section>

            <section class="md-card overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F5F7FB] text-xs uppercase text-[#64748B] border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama &amp; Pertanyaan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($symptoms as $s)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-[#14213D]">{{ $s->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#14213D]">{{ $s->name }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $s->question_text }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $s->is_active ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.knowledge-base.symptoms.destroy', $s) }}" class="inline" onsubmit="return confirm('Hapus gejala ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        {{-- TAB: DAMAGES --}}
        <div x-show="activeTab === 'damages'" style="display: none;" class="space-y-6">
            <section class="md-card p-6">
                <h2 class="font-bold text-base text-[#14213D] mb-4">Tambah Kemungkinan Kerusakan</h2>
                <form method="POST" action="{{ route('admin.knowledge-base.damages.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kode *</label>
                            <input name="code" type="text" required class="md-input uppercase" placeholder="K006">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Nama Kemungkinan Kerusakan *</label>
                            <input name="name" type="text" required class="md-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Severity *</label>
                            <select name="severity" required class="md-input">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kategori Sistem *</label>
                            <input name="system_category" type="text" required class="md-input" placeholder="Pengereman / Pengapian / Kelistrikan / CVT">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Peringatan Keselamatan Khusus</label>
                            <input name="safety_warning" type="text" class="md-input" placeholder="Isi jika berisiko keselamatan tinggi">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Kemungkinan Penyebab</label>
                            <textarea name="causes" rows="2" class="md-input"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#14213D] mb-1">Saran Pemeriksaan Aman</label>
                            <textarea name="recommended_action" rows="2" class="md-input"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Simpan Kerusakan</button>
                    </div>
                </form>
            </section>

            <section class="md-card overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F5F7FB] text-xs uppercase text-[#64748B] border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Kerusakan &amp; Kategori</th>
                            <th class="px-4 py-3">Severity</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($damages as $d)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-[#14213D]">{{ $d->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#14213D]">{{ $d->name }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $d->system_category }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase
                                        {{ in_array($d->severity, ['critical', 'high']) ? 'bg-red-100 text-red-800' : ($d->severity === 'medium' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $d->severity }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.knowledge-base.damages.destroy', $d) }}" class="inline" onsubmit="return confirm('Hapus kerusakan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </div>
@endsection
