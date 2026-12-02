@extends('layouts.app', ['title' => 'Tambah Motor', 'header' => 'Tambah Sepeda Motor'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('motorcycles.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Garasi
        </a>

        <div class="md-card p-6" x-data="{ preview: null }">
            <form method="POST" action="{{ route('motorcycles.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="brand" class="block text-sm font-semibold text-[#14213D] mb-1.5">Merek <span class="text-[#DC2626]">*</span></label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand') }}" required class="md-input" placeholder="Contoh: Honda, Yamaha">
                        @error('brand') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="model" class="block text-sm font-semibold text-[#14213D] mb-1.5">Model / Tipe <span class="text-[#DC2626]">*</span></label>
                        <input id="model" name="model" type="text" value="{{ old('model') }}" required class="md-input" placeholder="Contoh: Vario 160 ABS">
                        @error('model') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="year" class="block text-sm font-semibold text-[#14213D] mb-1.5">Tahun</label>
                        <input id="year" name="year" type="number" min="1950" max="{{ date('Y') + 1 }}" value="{{ old('year') }}" class="md-input tabular-nums" placeholder="2024">
                        @error('year') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="plate_no" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nomor Polisi</label>
                        <input id="plate_no" name="plate_no" type="text" value="{{ old('plate_no') }}" class="md-input uppercase" placeholder="B 1234 XYZ">
                        @error('plate_no') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="last_odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kilometer Saat Ini</label>
                        <input id="last_odometer_km" name="last_odometer_km" type="number" min="0" value="{{ old('last_odometer_km', 0) }}" class="md-input tabular-nums">
                        @error('last_odometer_km') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="photo" class="block text-sm font-semibold text-[#14213D] mb-1.5">Foto Motor <span class="font-normal text-[#64748B]">(Opsional, JPG/PNG/WEBP maks 5MB)</span></label>
                    <input
                        id="photo"
                        name="photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                        class="block w-full text-sm text-[#64748B] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-[#2563EB] hover:file:bg-blue-100"
                    >
                    @error('photo') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror

                    <template x-if="preview">
                        <div class="mt-3">
                            <img :src="preview" alt="Pratinjau foto motor" class="h-40 rounded-xl object-cover border border-slate-200">
                        </div>
                    </template>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-[#14213D] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-[#2563EB]">
                    <span>Jadikan motor aktif di dashboard</span>
                </label>

                <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('motorcycles.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Motor</button>
                </div>
            </form>
        </div>
    </div>
@endsection
