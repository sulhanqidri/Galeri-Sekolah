<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Manajemen Akun - {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

@php
    $statusPresentation = [
        'active' => [
            'label' => 'Aktif',
            'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'dot' => 'bg-emerald-500',
        ],
        'pending' => [
            'label' => 'Menunggu',
            'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'dot' => 'bg-amber-500',
        ],
        'suspended' => [
            'label' => 'Ditangguhkan',
            'class' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
            'dot' => 'bg-orange-500',
        ],
        'disabled' => [
            'label' => 'Dinonaktifkan',
            'class' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'dot' => 'bg-rose-500',
        ],
    ];
@endphp

<div class="min-h-screen">

    <!-- DESKTOP SIDEBAR -->
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col border-r border-slate-200 bg-white lg:flex">

        <div class="border-b border-slate-100 px-6 py-6">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-700 text-sm font-extrabold tracking-wide text-white shadow-sm">
                    GS
                </div>
                <div>
                    <p class="text-sm font-extrabold tracking-wide text-slate-900">
                        GALERI SEKOLAH
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        SMKN 1 Krangkeng
                    </p>
                </div>
            </div>
        </div>

        <div class="px-4 pt-7">
            <p class="px-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">
                Menu utama
            </p>

            <nav class="mt-3 space-y-1">

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-blue-700">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="8" height="8" rx="1.5"/>
                        <rect x="13" y="3" width="8" height="5" rx="1.5"/>
                        <rect x="13" y="10" width="8" height="11" rx="1.5"/>
                        <rect x="3" y="13" width="8" height="8" rx="1.5"/>
                    </svg>
                    Dashboard
                </a>

                @can('users.view')
                    <a href="{{ route('admin.accounts.index') }}"
                       aria-current="page"
                       class="flex items-center gap-3 rounded-xl bg-blue-50 px-3 py-3 text-sm font-semibold text-blue-700 ring-1 ring-inset ring-blue-100">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="10" cy="7" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 8v6m3-3h-6"/>
                        </svg>
                        Manajemen Akun
                    </a>
                @endcan

                @if (config('events.enabled') && (auth()->user()->can('events.create') || auth()->user()->hasAnyRole(['teacher', 'student'])))
                    <a href="{{ route('events.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-blue-700">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="17" rx="2"/>
                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        Kegiatan
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-blue-700">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="8" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>
                    </svg>
                    Profil Saya
                </a>

            </nav>
        </div>

        <div class="mt-auto border-t border-slate-100 p-5">
            <div class="mb-4 rounded-xl bg-slate-50 p-3">
                <p class="truncate text-sm font-semibold text-slate-800">
                    {{ auth()->user()->name }}
                </p>
                <p class="mt-1 truncate text-xs text-slate-500">
                    {{ auth()->user()->username }}
                </p>
                <p class="mt-2 inline-flex rounded-full bg-blue-50 px-2 py-1 text-[11px] font-semibold text-blue-700">
                    {{ auth()->user()->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role))->implode(', ') ?: 'Pengguna' }}
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                    Keluar dari akun
                </button>
            </form>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="min-h-screen min-w-0 lg:pl-72">

        <!-- TOP HEADER -->
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-200/30 backdrop-blur">

            <div class="mx-auto flex max-w-screen-2xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">

                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">
                        Administrasi Sekolah
                    </p>
                    <h1 class="mt-1 truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                        Manajemen Akun
                    </h1>
                </div>

                <div class="hidden items-center gap-3 sm:flex">
                    <a href="{{ route('profile.edit') }}"
                       class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Profil
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                            Keluar
                        </button>
                    </form>
                </div>

            </div>

            <!-- MOBILE NAVIGATION -->
            <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-4 py-3 lg:hidden">
                <a href="{{ route('dashboard') }}"
                   class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Dashboard
                </a>

                @can('users.view')
                    <a href="{{ route('admin.accounts.index') }}"
                       class="shrink-0 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700">
                        Manajemen Akun
                    </a>
                @endcan

                @if (config('events.enabled') && (auth()->user()->can('events.create') || auth()->user()->hasAnyRole(['teacher', 'student'])))
                    <a href="{{ route('events.index') }}"
                       class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Kegiatan
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}"
                   class="shrink-0 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Profil Saya
                </a>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                        Keluar
                    </button>
                </form>
            </nav>
        </header>

        <main class="mx-auto max-w-screen-2xl space-y-7 px-4 py-7 sm:px-6 lg:px-8 lg:py-9">

            <!-- PAGE INTRO -->
            <section class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
                        <a href="{{ route('dashboard') }}" class="hover:text-blue-700">
                            Dashboard
                        </a>
                        <span>/</span>
                        <span class="text-slate-600">Manajemen Akun</span>
                    </div>

                    <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        Kelola pengguna sekolah
                    </h2>

                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">
                        Kelola akun, proses aktivasi, dan verifikasi identitas guru serta siswa dari satu tempat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('users.create')
                        <a href="{{ route('admin.accounts.import') }}"
                           class="rounded-xl bg-indigo-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-800">
                            Import Akun
                        </a>
                    @endcan
                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <p class="text-xs text-slate-500">Login sebagai</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">
                            {{ auth()->user()->username }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- FEEDBACK -->
            @if (session('status'))
                <div role="status"
                     class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                    <span class="font-bold">Selesai</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert"
                     class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- ACCOUNT SUMMARY -->
            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">
                        Ringkasan akun
                    </h2>
                    <span class="text-xs text-slate-400">
                        Data terkini
                    </span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-500">Total akun</p>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="9" cy="8" r="4"/>
                                    <path stroke-linecap="round" d="M2 21a7 7 0 0 1 14 0m2-13h5m-2.5-2.5v5"/>
                                </svg>
                            </span>
                        </div>
                        <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format((int) ($summary->total ?? 0), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">Seluruh pengguna terdaftar</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-500">Akun aktif</p>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
                                </svg>
                            </span>
                        </div>
                        <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format((int) ($summary->active ?? 0), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">Dapat menggunakan aplikasi</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-500">Menunggu aktivasi</p>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" d="M12 7v5l3 2"/>
                                </svg>
                            </span>
                        </div>
                        <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format((int) ($summary->pending ?? 0), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">Memerlukan proses aktivasi</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-500">Akun dibatasi</p>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" d="M8 8l8 8"/>
                                </svg>
                            </span>
                        </div>
                        <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format((int) ($summary->restricted ?? 0), 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">Ditangguhkan atau dinonaktifkan</p>
                    </article>

                </div>
            </section>

            <!-- CREATE ACCOUNT -->
            @can('users.create')
                <section>
                    <details class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                             @if ($errors->any()) open @endif>

                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-5 transition hover:bg-slate-50 sm:px-6">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="9" cy="8" r="4"/>
                                        <path stroke-linecap="round" d="M2 21a7 7 0 0 1 14 0m4-13v8m-4-4h8"/>
                                    </svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">
                                        Buat akun baru
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-500">
                                        Daftarkan pengguna dan terbitkan token aktivasi.
                                    </span>
                                </span>
                            </div>

                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-xl text-slate-500 transition group-open:rotate-45">
                                +
                            </span>
                        </summary>

                        <div class="border-t border-slate-100 px-5 py-6 sm:px-6">
                            <div class="mb-5">
                                <h3 class="text-sm font-semibold text-slate-800">
                                    Informasi pengguna
                                </h3>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    Akun baru akan berstatus pending. Pemilik akun menggunakan token untuk membuat username dan password sendiri.
                                </p>
                            </div>

                            <form method="POST" action="{{ route('admin.accounts.store') }}"
                                  class="grid gap-5 md:grid-cols-2">
                                @csrf

                                <div>
                                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                                        Nama lengkap
                                    </label>
                                    <input id="name" name="name" type="text"
                                           value="{{ old('name') }}"
                                           maxlength="255" required
                                           autocomplete="name"
                                           placeholder="Masukkan nama lengkap"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                </div>

                                <div>
                                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">
                                        Email <span class="font-normal text-slate-400">(opsional)</span>
                                    </label>
                                    <input id="email" name="email" type="email"
                                           value="{{ old('email') }}"
                                           maxlength="255"
                                           autocomplete="email"
                                           placeholder="nama@sekolah.sch.id"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5 md:col-span-2">
                                    <p class="text-xs text-slate-500">
                                        Token aktivasi hanya ditampilkan setelah akun berhasil dibuat.
                                    </p>
                                    <button type="submit"
                                            class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20">
                                        Buat akun dan terbitkan token
                                    </button>
                                </div>
                            </form>
                        </div>
                    </details>
                </section>
            @endcan

            <!-- ACCOUNT TABLE -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">
                                Daftar akun
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ number_format($users->total(), 0, ',', '.') }} akun ditemukan.
                            </p>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Maksimal 20 akun per halaman
                        </span>
                    </div>

                    <!-- SEARCH AND FILTER -->
                    <form id="account-search-form"
                          method="GET"
                          action="{{ route('admin.accounts.index') }}"
                          class="mt-5 grid gap-3 md:grid-cols-[minmax(0,1fr)_210px_auto]">

                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="m20 20-4-4"/>
                            </svg>
                            <input id="account-search-input"
                                   name="search"
                                   type="search"
                                   autocomplete="off"
                                   value="{{ $filters['search'] ?? '' }}"
                                   placeholder="Cari nama, email, atau username..."
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
                            <p class="mt-1.5 pl-1 text-[11px] text-slate-400">
                                Hasil diperbarui otomatis saat mengetik.
                            </p>
                        </div>

                        <select id="account-status-filter"
                                name="status"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700 outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">Semua status</option>
                            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                            <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Menunggu</option>
                            <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Ditangguhkan</option>
                            <option value="disabled" @selected(($filters['status'] ?? '') === 'disabled')>Dinonaktifkan</option>
                        </select>

                        <div class="flex gap-2">
                            <button type="submit"
                                    class="flex-1 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 md:flex-none">
                                Terapkan
                            </button>
                            <a href="{{ route('admin.accounts.index') }}"
                               class="flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-4">Pengguna</th>
                                <th class="px-5 py-4">Username</th>
                                <th class="px-5 py-4">Status</th>
                                <th class="px-5 py-4">Role</th>
                                <th class="px-5 py-4">Tanggal dibuat</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse ($users as $user)
                                @php
                                    $status = $statusPresentation[$user->account_status]
                                        ?? [
                                            'label' => ucfirst($user->account_status),
                                            'class' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
                                            'dot' => 'bg-slate-400',
                                        ];
                                @endphp

                                <tr class="transition hover:bg-slate-50/80">

                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-800">
                                                    {{ $user->name }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-400">
                                                    {{ $user->email ?: 'Tanpa email' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 font-medium text-slate-700">
                                        {{ $user->username ?: 'Belum dibuat' }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $status['class'] }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $status['dot'] }}"></span>
                                            {{ $status['label'] }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ($user->getRoleNames() as $role)
                                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                    {{ \Illuminate\Support\Str::headline($role) }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-slate-400">
                                                    Belum ada role
                                                </span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-500">
                                        {{ $user->created_at?->format('d M Y, H:i') ?? '—' }}
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('admin.accounts.show', $user) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-200 hover:bg-blue-50">
                                            Detail
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                                            </svg>
                                        </a>
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center">
                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                                <circle cx="9" cy="8" r="4"/>
                                                <path stroke-linecap="round" d="M2 21a7 7 0 0 1 14 0"/>
                                                <path stroke-linecap="round" d="M19 8v6m-3-3h6"/>
                                            </svg>
                                        </div>
                                        <p class="mt-4 font-semibold text-slate-700">
                                            Tidak ada akun ditemukan
                                        </p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            Ubah kata pencarian atau filter status.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}</span>
                        dari
                        <span class="font-semibold text-slate-700">{{ $users->total() }}</span>
                        akun
                    </p>

                    <div class="text-sm">
                        {{ $users->links() }}
                    </div>
                </div>

            </section>

            <footer class="border-t border-slate-200 py-5 text-center text-xs text-slate-400">
                Galeri Sekolah · SMKN 1 Krangkeng
            </footer>

        </main>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('account-search-form');
    const searchInput = document.getElementById('account-search-input');
    const statusFilter = document.getElementById('account-status-filter');

    if (!form || !searchInput || !statusFilter) {
        return;
    }

    let debounceTimer = null;

    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => {
            form.requestSubmit();
        }, 400);
    });

    form.addEventListener('submit', () => {
        window.clearTimeout(debounceTimer);
    });

    statusFilter.addEventListener('change', () => {
        window.clearTimeout(debounceTimer);
        form.requestSubmit();
    });
})();
</script>

</body>
</html>
