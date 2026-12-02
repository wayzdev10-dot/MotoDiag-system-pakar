@extends('layouts.guest', ['title' => 'Daftar Akun'])

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-[#14213D]">Buat Akun MotoDiag</h1>
        <p class="text-sm text-[#64748B] mt-1">Mulai dokumentasikan kondisi dan perawatan motor Anda.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nama Lengkap</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                class="md-input @error('name') border-red-500 @enderror"
                placeholder="Contoh: Budi Santoso"
            >
            @error('name')
                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-[#14213D] mb-1.5">Alamat Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                class="md-input @error('email') border-red-500 @enderror"
                placeholder="nama@email.com"
            >
            @error('email')
                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-semibold text-[#14213D] mb-1.5">Nomor Telepon <span class="font-normal text-[#64748B]">(Opsional)</span></label>
            <input
                id="phone"
                name="phone"
                type="text"
                value="{{ old('phone') }}"
                autocomplete="tel"
                class="md-input @error('phone') border-red-500 @enderror"
                placeholder="08xxxxxxxxxx"
            >
            @error('phone')
                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-[#14213D] mb-1.5">Kata Sandi</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                class="md-input @error('password') border-red-500 @enderror"
                placeholder="Minimal 8 karakter"
            >
            @error('password')
                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-[#14213D] mb-1.5">Konfirmasi Kata Sandi</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                class="md-input"
                placeholder="Ulangi kata sandi"
            >
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            Daftar Sekarang
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-[#64748B]">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-[#2563EB] hover:underline">Masuk di sini</a>
    </p>
@endsection
