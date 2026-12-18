<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - {{ config('app.name', 'Galeri Sekolah') }}</title>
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
                    Galeri Sekolah
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Masuk menggunakan akun sekolah yang telah terdaftar.
                </p>
            </div>

            @if (session('status'))
                <div role="status" class="mb-5 rounded-lg bg-[#E7F4ED] p-4 text-sm text-[#143E2A]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="username" class="mb-2 block text-sm font-medium">
                        Username
                    </label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        maxlength="32"
                        required
                        autofocus
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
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
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-[#1F5C3D] focus:ring-2 focus:ring-[#E7F4ED]"
                    >
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="rounded border-slate-300 text-[#1F5C3D] focus:ring-[#1F5C3D]"
                    >
                    Ingat saya
                </label>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-[#1F5C3D] px-4 py-3 font-semibold text-white transition hover:bg-[#0D2B1D] focus:outline-none focus:ring-2 focus:ring-[#1F5C3D] focus:ring-offset-2"
                >
                    Masuk
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-slate-500">
                Akses akun dikelola oleh administrator sekolah.
            </p>
        </section>
    </main>
</body>
</html>
