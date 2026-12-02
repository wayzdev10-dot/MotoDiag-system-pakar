@extends('layouts.app', ['title' => 'Catat Ganti Oli', 'header' => 'Catat Penggantian Oli'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('oil-changes.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Manajemen Oli
        </a>

        <div class="md-card p-6" x-data="{ oilPreview: null, odoPreview: null }">
            <form method="POST" action="{{ route('oil-changes.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid sm:grid-cols-2 gap-4">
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
                        <label for="change_date" class="block text-sm font-semibold text-[#14213D] mb-1">Tanggal Penggantian *</label>
                        <input id="change_date" name="change_date" type="date" value="{{ old('change_date', date('Y-m-d')) }}" required class="md-input">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="brand" class="block text-sm font-semibold text-[#14213D] mb-1">Merek Oli *</label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand') }}" required class="md-input" placeholder="Motul / Shell / AHM">
                        @error('brand') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="product_name" class="block text-sm font-semibold text-[#14213D] mb-1">Tipe / Produk</label>
                        <input id="product_name" name="product_name" type="text" value="{{ old('product_name') }}" class="md-input" placeholder="Scooter Power LE">
                    </div>
                    <div>
                        <label for="viscosity" class="block text-sm font-semibold text-[#14213D] mb-1">Viskositas</label>
                        <input id="viscosity" name="viscosity" type="text" value="{{ old('viscosity') }}" class="md-input" placeholder="10W-30 / 10W-40">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="volume_ml" class="block text-sm font-semibold text-[#14213D] mb-1">Volume (ml)</label>
                        <input id="volume_ml" name="volume_ml" type="number" min="100" value="{{ old('volume_ml', 800) }}" class="md-input tabular-nums">
                    </div>
                    <div>
                        <label for="price" class="block text-sm font-semibold text-[#14213D] mb-1">Harga (Rp) *</label>
                        <input id="price" name="price" type="number" min="0" step="500" value="{{ old('price', 0) }}" required class="md-input tabular-nums">
                        @error('price') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1">Kilometer Saat Ganti *</label>
                        <input id="odometer_km" name="odometer_km" type="number" min="0" value="{{ old('odometer_km') }}" required class="md-input tabular-nums">
                        @error('odometer_km') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-[#F5F7FB] space-y-3">
                    <p class="text-xs font-bold text-[#14213D]">Target Penggantian Berikutnya (Sesuai Panduan Pabrikan/Pengguna)</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="next_target_km" class="block text-xs font-semibold text-[#14213D] mb-1">Target Kilometer Berikutnya</label>
                            <input id="next_target_km" name="next_target_km" type="number" min="1" value="{{ old('next_target_km') }}" class="md-input tabular-nums" placeholder="Contoh: 4100">
                            @error('next_target_km') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="next_target_date" class="block text-xs font-semibold text-[#14213D] mb-1">Target Tanggal Berikutnya</label>
                            <input id="next_target_date" name="next_target_date" type="date" value="{{ old('next_target_date') }}" class="md-input">
                            @error('next_target_date') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#14213D] cursor-pointer">
                        <input type="hidden" name="create_reminder" value="0">
                        <input type="checkbox" name="create_reminder" value="1" checked class="rounded border-slate-300 text-[#2563EB]">
                        <span>Buat pengingat otomatis berdasarkan target di atas</span>
                    </label>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="oil_photo" class="block text-sm font-semibold text-[#14213D] mb-1">Foto Botol Oli</label>
                        <input id="oil_photo" name="oil_photo" type="file" accept="image/jpeg,image/png,image/webp" @change="oilPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-xs text-[#64748B]">
                        @error('oil_photo') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        <template x-if="oilPreview"><img :src="oilPreview" alt="Preview oli" class="mt-2 h-28 rounded-lg object-cover border"></template>
                    </div>
                    <div>
                        <label for="odometer_photo" class="block text-sm font-semibold text-[#14213D] mb-1">Foto Odometer</label>
                        <input id="odometer_photo" name="odometer_photo" type="file" accept="image/jpeg,image/png,image/webp" @change="odoPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-xs text-[#64748B]">
                        @error('odometer_photo') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                        <template x-if="odoPreview"><img :src="odoPreview" alt="Preview odometer" class="mt-2 h-28 rounded-lg object-cover border"></template>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-[#14213D] mb-1">Catatan Tambahan</label>
                    <textarea id="notes" name="notes" rows="2" class="md-input">{{ old('notes') }}</textarea>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('oil-changes.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Catatan Oli</button>
                </div>
            </form>
        </div>
    </div>
@endsection
