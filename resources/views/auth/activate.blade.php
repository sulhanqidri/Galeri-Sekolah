<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Aktivasi Akun - {{ config('app.name', 'Galeri Sekolah') }}</title>
    <meta name="theme-color" content="#0D2B1D">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FBF8F0] text-slate-900">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <section class="w-full max-w-md rounded-2xl border border-[#E7EAE5] bg-white p-8 shadow-[0_18px_50px_rgba(13,43,29,0.08)]">
            <div class="mb-8 text-center">
                <div class="mb-5 flex justify-center"><img src="{{ asset('images/crest-smkn1-krangkeng.webp') }}" alt="Lambang SMKN 1 Krangkeng" width="96" height="104" decoding="async" class="h-24 w-auto object-contain"></div>
                <p class="text-sm font-semibold uppercase tracking-widest text-[#1F5C3D]">
                    SMKN 1 Krangkeng
                </p>
                <h1 class="mt-3 text-3xl font-bold tracking-tight">
                    Aktivasi Akun
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Masukkan token dari administrator sekolah, lalu tentukan username dan password.
                </p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('activation.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="token" class="mb-2 block text-sm font-medium">
                        Token aktivasi
                    </label>
                    <input
                        id="token"
                        name="token"
                        type="text"
                        minlength="64"
                        maxlength="64"
                        pattern="[a-f0-9]{64}"
                        required
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 font-mono text-sm outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
                </div>

                <div>
                    <label for="username" class="mb-2 block text-sm font-medium">
                        Username pilihan Anda
                    </label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        minlength="4"
                        maxlength="32"
                        required
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        placeholder="contoh: nama.siswa01"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
                    <p class="mt-2 text-xs text-slate-500">
                        4–32 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung. Username tidak dapat diubah sendiri setelah aktivasi.
                    </p>
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-medium">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium">
                        Konfirmasi password
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-[#1F5C3D] px-4 py-3 font-semibold text-white transition hover:bg-[#0D2B1D] focus:outline-none focus:ring-2 focus:ring-[#1F5C3D] focus:ring-offset-2"
                >
                    Aktifkan Kredensial
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-slate-500">
                Token berlaku 24 jam dan hanya dapat digunakan satu kali. Akun menunggu verifikasi sekolah sebelum dapat digunakan untuk login.
            </p>

            <p class="mt-4 text-center text-sm">
                <a href="{{ route('login') }}" class="font-medium text-[#1F5C3D] hover:underline">
                    Kembali ke halaman masuk
                </a>
            </p>
        </section>
    </main>
</body>
</html>
