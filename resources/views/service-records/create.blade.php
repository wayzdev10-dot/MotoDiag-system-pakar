@extends('layouts.app', ['title' => 'Catat Servis', 'header' => 'Catat Servis / Perbaikan'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('service-records.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Riwayat Servis
        </a>

        <div class="md-card p-6" x-data="{ preview: null }">
            <form method="POST" action="{{ route('service-records.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="motorcycle_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Motor *</label>
                        <select id="motorcycle_id" name="motorcycle_id" required class="md-input">
                            @foreach($motorcycles as $moto)
                                <option value="{{ $moto->id }}" @selected(old('motorcycle_id', $prefillMotorcycleId) == $moto->id)>
                                    {{ $moto->brand }} {{ $moto->model }}
                                </option>
                            @endforeach
                        </select>
                        @error('motorcycle_id') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="service_date" class="block text-sm font-semibold text-[#14213D] mb-1.5">Tanggal Servis *</label>
                        <input id="service_date" name="service_date" type="date" value="{{ old('service_date', date('Y-m-d')) }}" required class="md-input">
                        @error('service_date') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="service_type" class="block text-sm font-semibold text-[#14213D] mb-1.5">Jenis Servis *</label>
                        <input id="service_type" name="service_type" type="text" value="{{ old('service_type') }}" required class="md-input" placeholder="Contoh: Perbaikan Rem / Servis Rutin">
                        @error('service_type') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="component_name" class="block text-sm font-semibold text-[#14213D] mb-1.5">Komponen Diperbaiki</label>
                        <input id="component_name" name="component_name" type="text" value="{{ old('component_name') }}" class="md-input" placeholder="Contoh: Sensor ABS / Busi / Kampas Rem">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kilometer Saat Servis</label>
                        <input id="odometer_km" name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}" class="md-input tabular-nums">
                    </div>
                    <div>
                        <label for="cost" class="block text-sm font-semibold text-[#14213D] mb-1.5">Biaya (Rp) *</label>
                        <input id="cost" name="cost" type="number" min="0" step="100" value="{{ old('cost', 0) }}" required class="md-input tabular-nums">
                        @error('cost') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-semibold text-[#14213D] mb-1.5">Status Perbaikan *</label>
                        <select id="status" name="status" required class="md-input">
                            <option value="completed" @selected(old('status', 'completed') === 'completed')>Selesai (Completed)</option>
                            <option value="in_progress" @selected(old('status') === 'in_progress')>Sedang Dikerjakan</option>
                            <option value="planned" @selected(old('status') === 'planned')>Direncanakan</option>
                            <option value="cancelled" @selected(old('status') === 'cancelled')>Dibatalkan</option>
                        </select>
                    </div>
                    <div>
                        <label for="verification_status" class="block text-sm font-semibold text-[#14213D] mb-1.5">Verifikasi Mekanik</label>
                        <select id="verification_status" name="verification_status" class="md-input">
                            <option value="unverified" @selected(old('verification_status', 'unverified') === 'unverified')>Catatan Pengguna</option>
                            <option value="mechanic_confirmed" @selected(old('verification_status') === 'mechanic_confirmed')>Dikonfirmasi Mekanik</option>
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="diagnosis_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Tautkan ke Diagnosis <span class="font-normal text-[#64748B]">(Opsional)</span></label>
                        <select id="diagnosis_id" name="diagnosis_id" class="md-input">
                            <option value="">-- Servis Rutin (Tanpa Diagnosis) --</option>
                            @foreach($diagnoses as $diag)
                                <option value="{{ $diag->id }}" @selected(old('diagnosis_id', $prefillDiagnosisId) == $diag->id)>
                                    #{{ $diag->id }} ({{ $diag->diagnosis_date->format('d/m/Y') }}) — {{ \Illuminate\Support\Str::limit($diag->complaint, 35) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="damage_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kerusakan Terkait <span class="font-normal text-[#64748B]">(Opsional)</span></label>
                        <select id="damage_id" name="damage_id" class="md-input">
                            <option value="">-- Tidak dipilih --</option>
                            @foreach($damages as $d)
                                <option value="{{ $d->id }}" @selected(old('damage_id', $prefillDamageId) == $d->id)>
                                    {{ $d->code }} — {{ $d->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-semibold text-[#14213D] mb-1.5">Deskripsi Pekerjaan</label>
                    <textarea id="description" name="description" rows="3" class="md-input" placeholder="Detail pekerjaan, suku cadang yang diganti, nama bengkel...">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="proof_photo" class="block text-sm font-semibold text-[#14213D] mb-1.5">Foto Bukti / Nota <span class="font-normal text-[#64748B]">(JPG/PNG/WEBP maks 5MB)</span></label>
                    <input
                        id="proof_photo"
                        name="proof_photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                        class="block w-full text-sm text-[#64748B] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-[#2563EB]"
                    >
                    @error('proof_photo') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    <template x-if="preview">
                        <img :src="preview" alt="Pratinjau bukti servis" class="mt-3 h-40 rounded-xl object-cover border border-slate-200">
                    </template>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('service-records.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Catatan Servis</button>
                </div>
            </form>
        </div>
    </div>
@endsection
