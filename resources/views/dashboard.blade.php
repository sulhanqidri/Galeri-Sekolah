@extends('layouts.app')

@section('page-title', 'Dashboard')
@section('page-kicker', 'Ruang kerja sekolah')
@section('page-description', 'Ringkasan akun dan akses Galeri Sekolah.')

@section('content')
@php
    $dashboardRoles = $user->getRoleNames()->map(
        fn ($role) => \Illuminate\Support\Str::headline($role)
    );
@endphp

<div class="space-y-8">
    <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-900 to-amber-900 px-6 py-9 text-white shadow-xl shadow-emerald-950/10 sm:px-9 sm:py-11">
        <div class="absolute inset-0 -z-10 opacity-20" aria-hidden="true">
            <div class="absolute -right-12 -top-24 h-72 w-72 rounded-full border-[36px] border-white/50"></div>
            <div class="absolute -bottom-36 right-56 h-72 w-72 rounded-full border-[36px] border-amber-200/60"></div>
            <div class="absolute bottom-0 left-0 h-1 w-36 bg-amber-300"></div>
        </div>
        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-2 text-[10px] font-extrabold uppercase tracking-[0.18em] text-amber-100">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                Portal dokumentasi sekolah
            </span>
            <p class="mt-6 text-sm font-medium text-emerald-100">Selamat datang kembali,</p>
            <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">{{ $user->name }}</h2>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-emerald-50/85 sm:text-base">
                Semua kegiatan, album, dan dokumentasi sekolah dikelola dari satu ruang kerja. Pilih menu sesuai hak akses akun Anda.
            </p>
            <div class="mt-6 flex flex-wrap gap-2">
                <span class="rounded-full border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-bold text-white">{{ '@'.$user->username }}</span>
                <span class="rounded-full border border-emerald-200/20 bg-emerald-300/10 px-3.5 py-2 text-xs font-bold text-emerald-50">
                    {{ ucfirst($user->account_status) }}
                </span>
            </div>
        </div>
        <div class="absolute bottom-0 right-0 hidden h-2 w-1/3 bg-gradient-to-l from-amber-300/90 to-transparent lg:block"></div>
    </section>

    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-emerald-800">Informasi akun</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-tight text-slate-950">Identitas pengguna</h2>
                <p class="mt-1 text-sm text-slate-500">Informasi yang tersimpan pada akun Anda.</p>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Username</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg>
                    </span>
                </div>
                <p class="mt-4 break-all text-2xl font-black tracking-tight text-slate-950">{{ $user->username }}</p>
                <p class="mt-1 text-xs text-slate-400">Identitas untuk masuk ke aplikasi</p>
            </article>

            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Status akun</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full {{ $user->account_status === 'active' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <p class="text-2xl font-black tracking-tight text-slate-950">{{ ucfirst($user->account_status) }}</p>
                </div>
                <p class="mt-1 text-xs text-slate-400">Status akses pengguna</p>
            </article>

            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Peran pengguna</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-yellow-50 text-yellow-800 ring-1 ring-inset ring-yellow-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                    </span>
                </div>
                <div class="mt-4 flex min-h-8 flex-wrap gap-1.5">
                    @forelse ($dashboardRoles as $role)
                        <span class="rounded-lg border border-emerald-100 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-800">{{ $role }}</span>
                    @empty
                        <span class="text-sm text-slate-400">Belum ada role</span>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-slate-400">Menentukan menu dan kewenangan</p>
            </article>
        </div>
    </section>

    <section>
        <div class="mb-4">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-emerald-800">Navigasi aplikasi</p>
            <h2 class="mt-1 text-xl font-extrabold tracking-tight text-slate-950">Akses cepat</h2>
            <p class="mt-1 text-sm text-slate-500">Buka modul yang tersedia untuk akun Anda.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @can('users.view')
                <a href="{{ route('admin.accounts.index') }}" class="group rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-100">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M20 8v6m-3-3h6"/></svg>
                        </span>
                        <span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-800" aria-hidden="true">→</span>
                    </div>
                    <h3 class="mt-5 text-base font-extrabold text-slate-950">Manajemen Akun</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Kelola akun pengguna, aktivasi, serta verifikasi identitas guru dan siswa.</p>
                    <p class="mt-4 text-xs font-extrabold uppercase tracking-wider text-emerald-800">Buka modul <span aria-hidden="true">↗</span></p>
                </a>
            @endcan

            @if (config('events.enabled') && ($user->can('events.create') || $user->hasAnyRole(['teacher', 'student'])))
                <a href="{{ route('events.index') }}" class="group rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-100">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </span>
                        <span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-800" aria-hidden="true">→</span>
                    </div>
                    <h3 class="mt-5 text-base font-extrabold text-slate-950">Kegiatan Sekolah</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Lihat kegiatan, pengelola, penugasan, dan album dokumentasi.</p>
                    <p class="mt-4 text-xs font-extrabold uppercase tracking-wider text-emerald-800">Buka modul <span aria-hidden="true">↗</span></p>
                </a>
            @endif

            @if (config('events.enabled'))
                <a href="{{ route('public.gallery.index') }}" class="group rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-yellow-50 text-yellow-800 ring-1 ring-inset ring-yellow-100">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                        </span>
                        <span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-800" aria-hidden="true">→</span>
                    </div>
                    <h3 class="mt-5 text-base font-extrabold text-slate-950">Galeri Publik</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Jelajahi dokumentasi kegiatan dan karya warga sekolah yang dipublikasikan.</p>
                    <p class="mt-4 text-xs font-extrabold uppercase tracking-wider text-emerald-800">Lihat galeri <span aria-hidden="true">↗</span></p>
                </a>
            @endif

            <a href="{{ route('profile.edit') }}" class="group rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg">
                <div class="flex items-center justify-between">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/></svg>
                    </span>
                    <span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-800" aria-hidden="true">→</span>
                </div>
                <h3 class="mt-5 text-base font-extrabold text-slate-950">Profil Saya</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Perbarui informasi profil dan kelola keamanan password akun.</p>
                <p class="mt-4 text-xs font-extrabold uppercase tracking-wider text-emerald-800">Buka profil <span aria-hidden="true">↗</span></p>
            </a>
        </div>
    </section>
</div>
@endsection
