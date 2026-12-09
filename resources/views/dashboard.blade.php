<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard - {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">
                SMKN 1 Krangkeng
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">
                Dashboard
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Galeri Sekolah
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('profile.edit') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">
                Profil Saya
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <section class="mb-8 rounded-2xl bg-white p-6 shadow-sm">
        <p class="text-sm text-slate-500">Selamat datang,</p>

        <h2 class="mt-1 text-2xl font-bold">
            {{ $user->name }}
        </h2>

        <p class="mt-2 text-sm text-slate-600">
            Anda berhasil masuk ke sistem Galeri Sekolah.
        </p>
    </section>

    <section class="grid gap-5 md:grid-cols-3">

        <article class="rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Username</p>
            <p class="mt-2 text-xl font-bold">
                {{ $user->username }}
            </p>
        </article>

        <article class="rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Status Akun</p>
            <p class="mt-2 text-xl font-bold">
                {{ ucfirst($user->account_status) }}
            </p>
        </article>

        <article class="rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Role</p>
            <p class="mt-2 text-xl font-bold">
                {{ $user->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role))->implode(', ') ?: 'Belum ada role' }}
            </p>
        </article>

    </section>

    <section class="mt-8">
        <h2 class="mb-4 text-xl font-bold">Menu Utama</h2>

        <div class="grid gap-5 md:grid-cols-2">

            @can('users.view')
                <a href="{{ route('admin.accounts.index') }}"
                   class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                    <h3 class="text-lg font-bold text-blue-700">
                        Manajemen Akun
                    </h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Kelola akun pengguna, aktivasi, dan verifikasi identitas guru serta siswa.
                    </p>
                    <p class="mt-4 text-sm font-semibold text-blue-700">
                        Buka Manajemen Akun →
                    </p>
                </a>
            @endcan

            <a href="{{ route('profile.edit') }}"
               class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-blue-400 hover:shadow-md">
                <h3 class="text-lg font-bold text-blue-700">
                    Profil Saya
                </h3>
                <p class="mt-2 text-sm text-slate-600">
                    Lihat dan perbarui informasi profil akun Anda.
                </p>
                <p class="mt-4 text-sm font-semibold text-blue-700">
                    Buka Profil →
                </p>
            </a>

        </div>
    </section>

    <footer class="mt-12 border-t border-slate-200 pt-5 text-center text-xs text-slate-500">
        Galeri Sekolah · SMKN 1 Krangkeng
    </footer>

</main>
</body>
</html>
