@extends('layouts.app', ['title' => 'Edit Servis', 'header' => 'Ubah Catatan Servis'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('service-records.index', ['motorcycle_id' => $serviceRecord->motorcycle_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Riwayat Servis
        </a>

        <div class="md-card p-6">
            <form method="POST" action="{{ route('service-records.update', $serviceRecord) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="service_type" class="block text-sm font-semibold text-[#14213D] mb-1.5">Jenis Servis *</label>
                        <input id="service_type" name="service_type" type="text" value="{{ old('service_type', $serviceRecord->service_type) }}" required class="md-input">
                    </div>
                    <div>
                        <label for="service_date" class="block text-sm font-semibold text-[#14213D] mb-1.5">Tanggal Servis *</label>
                        <input id="service_date" name="service_date" type="date" value="{{ old('service_date', $serviceRecord->service_date->toDateString()) }}" required class="md-input">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="component_name" class="block text-sm font-semibold text-[#14213D] mb-1.5">Komponen</label>
                        <input id="component_name" name="component_name" type="text" value="{{ old('component_name', $serviceRecord->component_name) }}" class="md-input">
                    </div>
                    <div>
                        <label for="odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kilometer</label>
                        <input id="odometer_km" name="odometer_km" type="number" min="0" value="{{ old('odometer_km', $serviceRecord->odometer_km) }}" class="md-input tabular-nums">
                    </div>
                    <div>
                        <label for="cost" class="block text-sm font-semibold text-[#14213D] mb-1.5">Biaya (Rp) *</label>
                        <input id="cost" name="cost" type="number" min="0" step="100" value="{{ old('cost', $serviceRecord->cost) }}" required class="md-input tabular-nums">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-semibold text-[#14213D] mb-1.5">Status *</label>
                        <select id="status" name="status" required class="md-input">
                            @foreach(['completed' => 'Selesai', 'in_progress' => 'Sedang Dikerjakan', 'planned' => 'Direncanakan', 'cancelled' => 'Dibatalkan'] as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('status', $serviceRecord->status) === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="verification_status" class="block text-sm font-semibold text-[#14213D] mb-1.5">Verifikasi</label>
                        <select id="verification_status" name="verification_status" class="md-input">
                            <option value="unverified" @selected(old('verification_status', $serviceRecord->verification_status) === 'unverified')>Catatan Pengguna</option>
                            <option value="mechanic_confirmed" @selected(old('verification_status', $serviceRecord->verification_status) === 'mechanic_confirmed')>Dikonfirmasi Mekanik</option>
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="diagnosis_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Diagnosis Terkait</label>
                        <select id="diagnosis_id" name="diagnosis_id" class="md-input">
                            <option value="">-- Tidak ditautkan --</option>
                            @foreach($diagnoses as $diag)
                                <option value="{{ $diag->id }}" @selected(old('diagnosis_id', $serviceRecord->diagnosis_id) == $diag->id)>#{{ $diag->id }} — {{ \Illuminate\Support\Str::limit($diag->complaint, 35) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="damage_id" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kerusakan Terkait</label>
                        <select id="damage_id" name="damage_id" class="md-input">
                            <option value="">-- Tidak dipilih --</option>
                            @foreach($damages as $d)
                                <option value="{{ $d->id }}" @selected(old('damage_id', $serviceRecord->damage_id) == $d->id)>{{ $d->code }} — {{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-semibold text-[#14213D] mb-1.5">Deskripsi</label>
                    <textarea id="description" name="description" rows="3" class="md-input">{{ old('description', $serviceRecord->description) }}</textarea>
                </div>

                <div>
                    <label for="proof_photo" class="block text-sm font-semibold text-[#14213D] mb-1.5">Ganti Foto Bukti</label>
                    <input id="proof_photo" name="proof_photo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-[#64748B]">
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('service-records.index', ['motorcycle_id' => $serviceRecord->motorcycle_id]) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
