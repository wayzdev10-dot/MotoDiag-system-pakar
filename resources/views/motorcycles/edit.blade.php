@extends('layouts.app', ['title' => 'Edit Motor', 'header' => 'Ubah Data Motor'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('motorcycles.show', $motorcycle) }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Detail Motor
        </a>

        <div class="md-card p-6" x-data="{ preview: null }">
            <form method="POST" action="{{ route('motorcycles.update', $motorcycle) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="brand" class="block text-sm font-semibold text-[#14213D] mb-1.5">Merek <span class="text-[#DC2626]">*</span></label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand', $motorcycle->brand) }}" required class="md-input">
                        @error('brand') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="model" class="block text-sm font-semibold text-[#14213D] mb-1.5">Model / Tipe <span class="text-[#DC2626]">*</span></label>
                        <input id="model" name="model" type="text" value="{{ old('model', $motorcycle->model) }}" required class="md-input">
                        @error('model') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="year" class="block text-sm font-semibold text-[#14213D] mb-1.5">Tahun</label>
                        <input id="year" name="year" type="number" min="1950" max="{{ date('Y') + 1 }}" value="{{ old('year', $motorcycle->year) }}" class="md-input tabular-nums">
                        @error('year') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="plate_no" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nomor Polisi</label>
                        <input id="plate_no" name="plate_no" type="text" value="{{ old('plate_no', $motorcycle->plate_no) }}" class="md-input uppercase">
                        @error('plate_no') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="last_odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kilometer Terakhir</label>
                        <input id="last_odometer_km" name="last_odometer_km" type="number" min="0" value="{{ old('last_odometer_km', $motorcycle->last_odometer_km) }}" class="md-input tabular-nums">
                        @error('last_odometer_km') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="photo" class="block text-sm font-semibold text-[#14213D] mb-1.5">Ganti Foto Motor <span class="font-normal text-[#64748B]">(Opsional)</span></label>
                    <input
                        id="photo"
                        name="photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                        class="block w-full text-sm text-[#64748B] file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-[#2563EB]"
                    >
                    @error('photo') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror

                    <template x-if="preview">
                        <img :src="preview" alt="Pratinjau foto baru" class="mt-3 h-40 rounded-xl object-cover border border-slate-200">
                    </template>
                </div>

                <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('motorcycles.show', $motorcycle) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
