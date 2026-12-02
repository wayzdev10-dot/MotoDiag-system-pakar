@extends('layouts.app', ['title' => 'Edit Catatan Oli', 'header' => 'Ubah Catatan Penggantian Oli'])

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('oil-changes.index', ['motorcycle_id' => $oilChange->motorcycle_id]) }}" class="inline-flex items-center gap-1.5 text-sm text-[#64748B] hover:text-[#14213D] mb-4">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Manajemen Oli
        </a>

        <div class="md-card p-6">
            <form method="POST" action="{{ route('oil-changes.update', $oilChange) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="brand" class="block text-sm font-semibold text-[#14213D] mb-1">Merek Oli *</label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand', $oilChange->brand) }}" required class="md-input">
                    </div>
                    <div>
                        <label for="product_name" class="block text-sm font-semibold text-[#14213D] mb-1">Produk</label>
                        <input id="product_name" name="product_name" type="text" value="{{ old('product_name', $oilChange->product_name) }}" class="md-input">
                    </div>
                    <div>
                        <label for="viscosity" class="block text-sm font-semibold text-[#14213D] mb-1">Viskositas</label>
                        <input id="viscosity" name="viscosity" type="text" value="{{ old('viscosity', $oilChange->viscosity) }}" class="md-input">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label for="change_date" class="block text-sm font-semibold text-[#14213D] mb-1">Tanggal *</label>
                        <input id="change_date" name="change_date" type="date" value="{{ old('change_date', $oilChange->change_date->toDateString()) }}" required class="md-input">
                    </div>
                    <div>
                        <label for="price" class="block text-sm font-semibold text-[#14213D] mb-1">Harga (Rp) *</label>
                        <input id="price" name="price" type="number" min="0" value="{{ old('price', $oilChange->price) }}" required class="md-input tabular-nums">
                    </div>
                    <div>
                        <label for="odometer_km" class="block text-sm font-semibold text-[#14213D] mb-1">KM Ganti *</label>
                        <input id="odometer_km" name="odometer_km" type="number" min="0" value="{{ old('odometer_km', $oilChange->odometer_km) }}" required class="md-input tabular-nums">
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="next_target_km" class="block text-sm font-semibold text-[#14213D] mb-1">Target KM Berikutnya</label>
                        <input id="next_target_km" name="next_target_km" type="number" min="1" value="{{ old('next_target_km', $oilChange->next_target_km) }}" class="md-input tabular-nums">
                    </div>
                    <div>
                        <label for="next_target_date" class="block text-sm font-semibold text-[#14213D] mb-1">Target Tanggal Berikutnya</label>
                        <input id="next_target_date" name="next_target_date" type="date" value="{{ old('next_target_date', $oilChange->next_target_date?->toDateString()) }}" class="md-input">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-[#14213D] mb-1">Catatan</label>
                    <textarea id="notes" name="notes" rows="2" class="md-input">{{ old('notes', $oilChange->notes) }}</textarea>
                </div>

                <div class="pt-3 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('oil-changes.index', ['motorcycle_id' => $oilChange->motorcycle_id]) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
