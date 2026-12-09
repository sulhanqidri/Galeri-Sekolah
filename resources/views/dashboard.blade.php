@extends('layouts.app')

@section('page-title', 'Dashboard')
@section('page-kicker', 'SMKN 1 Krangkeng')
@section('page-description', 'Ringkasan akun dan akses Galeri Sekolah.')

@section('content')
<div class="space-y-7">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-800 via-blue-700 to-indigo-800 p-6 text-white shadow-sm sm:p-8">
        <div class="relative z-10 max-w-2xl">
            <p class="text-sm font-medium text-blue-100">Selamat datang kembali,</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $user->name }}</h2>
            <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">
                Anda masuk ke ruang kerja Galeri Sekolah. Gunakan menu yang tersedia sesuai hak akses akun.
            </p>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-inset ring-white/20">
                    {{ $user->username }}
                </span>
                <span class="rounded-full bg-emerald-400/15 px-3 py-1.5 text-xs font-semibold text-emerald-50 ring-1 ring-inset ring-emerald-200/30">
                    {{ ucfirst($user->account_status) }}
                </span>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full border-[28px] border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-28 h-64 w-64 rounded-full border-[28px] border-white/10"></div>
    </section>

    @php
        $dashboardRoles = $user->getRoleNames()->map(
            fn ($role) => \Illuminate\Support\Str::headline($role)
        );
    @endphp

    <section>
        <div class="mb-3">
            <h2 class="text-sm font-bold text-slate-800">Informasi akun</h2>
            <p class="mt-1 text-xs text-slate-500">Informasi yang melekat pada akun Anda.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Username</p>
                <p class="mt-3 break-all text-xl font-bold text-slate-900">{{ $user->username }}</p>
                <p class="mt-1 text-xs text-slate-400">Identitas untuk masuk ke aplikasi</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Status akun</p>
                <div class="mt-3 flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full {{ $user->account_status === 'active' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <p class="text-xl font-bold text-slate-900">{{ ucfirst($user->account_status) }}</p>
                </div>
                <p class="mt-1 text-xs text-slate-400">Status akses pengguna</p>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:col-span-2 xl:col-span-1">
                <p class="text-sm font-medium text-slate-500">Peran pengguna</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @forelse ($dashboardRoles as $role)
                        <span class="rounded-lg bg-blue-50 px-2.5 py-1.5 text-sm font-semibold text-blue-700">{{ $role }}</span>
                    @empty
                        <span class="text-sm text-slate-400">Belum ada role</span>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-slate-400">Menentukan menu dan kewenangan</p>
            </article>
        </div>
    </section>

    <section>
        <div class="mb-3">
            <h2 class="text-sm font-bold text-slate-800">Akses cepat</h2>
            <p class="mt-1 text-xs text-slate-500">Buka area kerja sesuai kewenangan akun.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @can('users.view')
                <a href="{{ route('admin.accounts.index') }}"
                   class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                    <div class="flex items-start justify-between gap-4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="10" cy="7" r="4"/>
                                <path stroke-linecap="round" d="M20 8v6m-3-3h6"/>
                            </svg>
                        </span>
                        <span class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-blue-700">→</span>
                    </div>
                    <h3 class="mt-5 text-base font-bold text-slate-900">Manajemen Akun</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Kelola akun pengguna, aktivasi, serta verifikasi identitas guru dan siswa.
                    </p>
                    <p class="mt-4 text-sm font-semibold text-blue-700">Buka Manajemen Akun</p>
                </a>
            @endcan

            <a href="{{ route('profile.edit') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md">
                <div class="flex items-start justify-between gap-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="8" r="4"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>
                        </svg>
                    </span>
                    <span class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-blue-700">→</span>
                </div>
                <h3 class="mt-5 text-base font-bold text-slate-900">Profil Saya</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Lihat identitas akun dan perbarui nama profil.
                </p>
                <p class="mt-4 text-sm font-semibold text-blue-700">Buka Profil</p>
            </a>
        </div>
    </section>
</div>
@endsection
