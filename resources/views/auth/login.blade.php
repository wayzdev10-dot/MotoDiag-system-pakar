@extends('layouts.guest', ['title' => 'Masuk'])

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-bold text-[#14213D]">Masuk ke MotoDiag</h1>
        <p class="text-sm text-[#64748B] mt-1">Akses garasi, diagnosis gejala, dan riwayat perawatan motor Anda.</p>
    </div>

    @if(session('success'))
        <div role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-3.5 py-2.5 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-[#14213D] mb-1.5">Alamat Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="md-input @error('email') border-red-500 @enderror"
                placeholder="nama@email.com"
            >
            @error('email')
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
                autocomplete="current-password"
                class="md-input @error('password') border-red-500 @enderror"
                placeholder="Masukkan kata sandi"
            >
            @error('password')
                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2 text-[#64748B] cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                <span>Ingat sesi saya</span>
            </label>
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">
            <i data-lucide="log-in" class="w-4 h-4"></i>
            Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-[#64748B]">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-[#2563EB] hover:underline">Daftar sekarang</a>
    </p>
@endsection
