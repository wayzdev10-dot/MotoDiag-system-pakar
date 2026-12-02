@extends('layouts.app', ['title' => 'Profil Saya', 'header' => 'Pengaturan Profil'])

@section('content')
    <div class="grid lg:grid-cols-2 gap-6">
        <section class="md-card p-6">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center">
                    <i data-lucide="user" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="font-bold text-[#14213D]">Informasi Akun</h2>
                    <p class="text-xs text-[#64748B]">Perbarui nama, email, dan nomor telepon Anda.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="md-input">
                    @error('name') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-[#14213D] mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="md-input">
                    @error('email') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nomor Telepon</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="md-input">
                    @error('phone') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between pt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-[#14213D] capitalize">
                        <i data-lucide="shield" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        Role: {{ $user->role }}
                    </span>
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </section>

        <section class="md-card p-6">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-[#F59E0B] flex items-center justify-center">
                    <i data-lucide="key-round" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="font-bold text-[#14213D]">Keamanan Kata Sandi</h2>
                    <p class="text-xs text-[#64748B]">Gunakan kata sandi kuat minimal 8 karakter.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required class="md-input">
                    @error('current_password') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kata Sandi Baru</label>
                    <input id="password" name="password" type="password" required class="md-input">
                    @error('password') <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-[#14213D] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="md-input">
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-secondary">Perbarui Kata Sandi</button>
                </div>
            </form>
        </section>
    </div>
@endsection
