<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Token Aktivasi - {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<main class="mx-auto max-w-2xl px-4 py-12">
    <section class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">
            Galeri Sekolah · Aktivasi Akun
        </p>
        <h1 class="mt-2 text-2xl font-bold">Token aktivasi berhasil diterbitkan</h1>

        <p class="mt-3 text-sm text-slate-600">
            Akun untuk <strong>{{ $user->name }}</strong> telah dibuat dengan status pending.
            Berikan token ini kepada pemilik akun melalui saluran yang aman.
        </p>

        <div class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            Token ini hanya ditampilkan pada halaman ini. Jangan kirim melalui grup publik,
            jangan masukkan ke URL, dan jangan menyimpan token dalam catatan atau log.
            Token berlaku 24 jam dan hanya dapat digunakan satu kali.
        </div>

        <div class="mt-6">
            <label for="activation-token" class="mb-2 block text-sm font-semibold">
                Token aktivasi
            </label>
            <textarea id="activation-token" readonly rows="3"
                      spellcheck="false"
                      class="w-full select-all rounded-lg border border-slate-300 bg-slate-50 p-3 font-mono text-sm"
                      onfocus="this.select()">{{ $token }}</textarea>
            <p class="mt-2 text-xs text-slate-500">
                Klik kolom token untuk memilih seluruh isi, lalu salin.
            </p>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.accounts.show', $user) }}"
               class="rounded-lg bg-blue-700 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                Kembali ke detail akun
            </a>
            <a href="{{ route('admin.accounts.index') }}"
               class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold">
                Daftar akun
            </a>
        </div>
    </section>
</main>
</body>
</html>
