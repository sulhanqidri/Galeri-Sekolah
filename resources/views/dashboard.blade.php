@extends('layouts.app')

@section('page-title', 'Dashboard')
@section('page-kicker', 'Workspace')
@section('page-description', 'Area kerja akun Galeri Sekolah.')

@section('content')
@php
    $dashboardRoles = $user->getRoleNames()->map(
        fn ($role) => \Illuminate\Support\Str::headline($role)
    );
    $canSeeEvents = config('events.enabled')
        && ($user->can('events.create') || $user->hasAnyRole(['teacher', 'student']));
@endphp

<div class="space-y-7">
    <section class="border-b border-[#D9DFDA] pb-5">
        <p class="text-xs font-medium text-[#1F5C3D]">Selamat datang kembali,</p>
        <div class="mt-1 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <h2 class="inline-block border-b-2 border-[#F4C84A] pb-1 text-[26px] font-semibold leading-tight tracking-tight text-[#303832]">{{ $user->name }}</h2>
                <p class="mt-2 text-sm text-[#777A70]">Pilih ruang kerja yang ingin Anda buka.</p>
            </div>
            <div class="text-xs text-[#7A827B]">
                <span class="inline-flex items-center rounded-full bg-[#E7F4ED] px-2.5 py-1 font-semibold text-[#1F5C3D]">{{ $user->account_status === 'active' ? 'Akun aktif' : \Illuminate\Support\Str::headline($user->account_status) }}</span>
                <span class="mx-1.5 text-[#D4D0C7]">·</span>
                <span>{{ '@'.$user->username }}</span>
            </div>
        </div>
    </section>

    <section>
        <div class="mb-4">
            <h3 class="text-sm font-semibold text-[#34372F]"><span class="mr-2 inline-block h-3 w-1 rounded-full bg-[#1F5C3D] align-middle"></span>Ruang kerja</h3>
            <p class="mt-1 text-xs text-[#7B7D73]">Menu ditampilkan sesuai hak akses akun Anda.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @if ($canSeeEvents)
                <a href="{{ route('events.index') }}"
                   class="group flex min-h-[174px] flex-col rounded-xl border border-[#DCE3DD] border-t-[3px] border-t-[#1F5C3D] bg-white p-5 transition-colors hover:border-[#B9CEBF]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#1F5C3D]">Dokumentasi</span>
                        <svg class="h-[18px] w-[18px] text-[#66816D] transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </div>
                    <h4 class="mt-5 text-[15px] font-semibold text-[#343B35]">Kegiatan sekolah</h4>
                    <p class="mt-1.5 max-w-[32ch] text-xs leading-5 text-[#818981]">Buka kegiatan yang Anda kelola atau yang ditugaskan kepada akun Anda.</p>
                    <span class="mt-auto pt-5 text-xs font-medium text-[#1F5C3D]">Lihat kegiatan</span>
                </a>
            @endif

            @can('live.manage')
                <a href="{{ route('live.operator') }}"
                   class="group flex min-h-[174px] flex-col rounded-xl border border-[#E4E8E3] border-t-[3px] border-t-[#D94A4A] bg-white p-5 transition-colors hover:border-[#D8B4B4]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#B4232C]">Siaran langsung</span>
                        <svg class="h-[18px] w-[18px] text-[#B4232C] transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2.5"/></svg>
                    </div>
                    <h4 class="mt-5 text-[15px] font-semibold text-[#343B35]">Live Streaming</h4>
                    <p class="mt-1.5 max-w-[32ch] text-xs leading-5 text-[#818981]">Siapkan kamera HP dan kelola siaran langsung kegiatan sekolah.</p>
                    <span class="mt-auto pt-5 text-xs font-medium text-[#1F5C3D]">Buka panel Live</span>
                </a>
            @endcan

            @can('users.view')
                <a href="{{ route('admin.accounts.index') }}"
                   class="group flex min-h-[174px] flex-col rounded-xl border border-[#E0E3E1] border-t-[3px] border-t-[#A6A6A8] bg-white p-5 transition-colors hover:border-[#B9CEBF]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#747A76]">Administrasi</span>
                        <svg class="h-[18px] w-[18px] text-[#7A8B7D] transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </div>
                    <h4 class="mt-5 text-[15px] font-semibold text-[#343B35]">Manajemen akun</h4>
                    <p class="mt-1.5 max-w-[32ch] text-xs leading-5 text-[#818981]">Kelola akun pengguna, aktivasi, dan verifikasi identitas.</p>
                    <span class="mt-auto pt-5 text-xs font-medium text-[#1F5C3D]">Kelola akun</span>
                </a>
            @endcan

            <a href="{{ route('profile.edit') }}"
               class="group flex min-h-[174px] flex-col rounded-xl border border-[#E0E3E1] border-t-[3px] border-t-[#A6A6A8] bg-white p-5 transition-colors hover:border-[#B9CEBF]">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#929A92]">Akun</span>
                    <svg class="h-[18px] w-[18px] text-[#7A8B7D] transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </div>
                <h4 class="mt-5 text-[15px] font-semibold text-[#343B35]">Profil saya</h4>
                <p class="mt-1.5 max-w-[32ch] text-xs leading-5 text-[#818981]">Periksa dan perbarui informasi profil akun Anda.</p>
                <span class="mt-auto pt-5 text-xs font-medium text-[#1F5C3D]">Buka profil</span>
            </a>

            @if (config('events.enabled'))
                <a href="{{ route('public.gallery.index') }}"
                   class="group flex min-h-[174px] flex-col rounded-xl border border-[#E4E8E3] border-t-[3px] border-t-[#F4C84A] bg-white p-5 transition-colors hover:border-[#D9C98C]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-semibold uppercase tracking-[.14em] text-[#9A7411]">Publik</span>
                        <svg class="h-[18px] w-[18px] text-[#7A8B7D] transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </div>
                    <h4 class="mt-5 text-[15px] font-semibold text-[#343B35]">Galeri publik</h4>
                    <p class="mt-1.5 max-w-[32ch] text-xs leading-5 text-[#818981]">Lihat dokumentasi kegiatan yang sudah diterbitkan untuk pengunjung.</p>
                    <span class="mt-auto pt-5 text-xs font-medium text-[#1F5C3D]">Lihat galeri</span>
                </a>
            @endif
        </div>
    </section>

    <section class="rounded-xl border border-[#E0E3E1] border-l-[3px] border-l-[#A6A6A8] bg-white px-5 py-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-xs font-semibold text-[#45483D]">Informasi akun</h3>
                <p class="mt-1 text-[11px] text-[#858D86]">Identitas dan peran yang terhubung dengan akun ini.</p>
            </div>
            <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                <div>
                    <dt class="text-[10px] uppercase tracking-[.1em] text-[#929286]">Username</dt>
                    <dd class="mt-1 text-xs font-medium text-[#4C4E43]">{{ $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-[.1em] text-[#9AA199]">Peran</dt>
                    <dd class="mt-1 text-xs font-medium text-[#4B544C]">{{ $dashboardRoles->implode(', ') ?: 'Belum ada role' }}</dd>
                </div>
            </dl>
        </div>
    </section>
</div>
@endsection
