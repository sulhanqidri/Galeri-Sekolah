@extends('layouts.app')

@section('page-title', 'Manajemen Akun')
@section('page-kicker', 'Administrasi pengguna')
@section('page-description', 'Kelola akun, aktivasi, dan verifikasi identitas guru serta siswa.')

@section('content')
@php
    $statusPresentation = [
        'active' => ['label' => 'Aktif', 'class' => 'ui-badge--active'],
        'pending' => ['label' => 'Menunggu', 'class' => 'ui-badge--pending'],
        'suspended' => ['label' => 'Ditangguhkan', 'class' => 'ui-badge--suspended'],
        'disabled' => ['label' => 'Dinonaktifkan', 'class' => 'ui-badge--disabled'],
    ];

    $summaryCards = [
        ['label' => 'Total akun', 'value' => $summary->total ?? 0, 'hint' => 'Seluruh pengguna terdaftar', 'accent' => 'ui-card--green', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
        ['label' => 'Akun aktif', 'value' => $summary->active ?? 0, 'hint' => 'Dapat menggunakan aplikasi', 'accent' => 'ui-card--gold', 'icon' => 'm5 12 4 4L19 6'],
        ['label' => 'Menunggu aktivasi', 'value' => $summary->pending ?? 0, 'hint' => 'Memerlukan proses aktivasi', 'accent' => 'ui-card--gray', 'icon' => 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z'],
        ['label' => 'Akun dibatasi', 'value' => $summary->restricted ?? 0, 'hint' => 'Ditangguhkan atau dinonaktifkan', 'accent' => 'ui-card--gray', 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 8l8 8'],
    ];
@endphp

<div class="space-y-6">

    {{-- Judul halaman --}}
    <section class="flex flex-col justify-between gap-4 border-b border-[#D9DFDA] pb-5 sm:flex-row sm:items-end">
        <div>
            <nav class="ui-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span>/</span>
                <span aria-current="page">Manajemen akun</span>
            </nav>
            <h2 class="ui-title mt-3">Kelola pengguna sekolah</h2>
            <p class="ui-sub max-w-2xl">Kelola akun, proses aktivasi, dan verifikasi identitas guru serta siswa dari satu tempat.</p>
        </div>

        @can('users.create')
            <a href="{{ route('admin.accounts.import') }}" class="ui-btn ui-btn--primary self-start sm:self-auto">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                Import akun
            </a>
        @endcan
    </section>

    {{-- Ringkasan --}}
    <section aria-label="Ringkasan akun">
        <h3 class="ui-heading ui-heading--gold mb-3">Ringkasan akun</h3>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($summaryCards as $card)
                <article class="ui-card {{ $card['accent'] }} p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-[#858D86]">{{ $card['label'] }}</p>
                        <span class="ui-avatar h-8 w-8">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $card['icon'] }}"/></svg>
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tracking-tight text-[#292D29]">{{ number_format((int) $card['value'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-[#9AA19B]">{{ $card['hint'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Buat akun --}}
    @can('users.create')
        <section>
            <details class="group ui-card ui-card--green overflow-hidden" @if ($errors->any()) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 transition hover:bg-[#FAFCFA] sm:px-6">
                    <span class="flex items-center gap-3">
                        <span class="ui-avatar h-10 w-10">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0m4-13v8m-4-4h8"/></svg>
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-[#303832]">Buat akun baru</span>
                            <span class="mt-0.5 block text-xs text-[#858D86]">Daftarkan pengguna dan terbitkan token aktivasi.</span>
                        </span>
                    </span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#D5DBD6] text-lg text-[#5B635C] transition group-open:rotate-45 group-open:border-[#1F5C3D] group-open:text-[#1F5C3D]">+</span>
                </summary>

                <div class="border-t border-[#EEF1ED] px-5 py-6 sm:px-6">
                    <h3 class="ui-heading ui-heading--gold">Informasi pengguna</h3>
                    <p class="ui-sub mb-5">Akun baru akan berstatus pending. Pemilik akun menggunakan token untuk membuat username dan password sendiri.</p>

                    <form method="POST" action="{{ route('admin.accounts.store') }}" class="grid gap-5 md:grid-cols-2">
                        @csrf

                        <div>
                            <label for="name" class="ui-label">Nama lengkap</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autocomplete="name" placeholder="Masukkan nama lengkap" class="ui-input">
                        </div>

                        <div>
                            <label for="email" class="ui-label">Email <span class="font-normal text-[#9AA19B]">(opsional)</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" placeholder="nama@sekolah.sch.id" class="ui-input">
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF1ED] pt-5 md:col-span-2">
                            <p class="text-xs text-[#858D86]">Token aktivasi hanya ditampilkan setelah akun berhasil dibuat.</p>
                            <button type="submit" class="ui-btn ui-btn--primary">Buat akun dan terbitkan token</button>
                        </div>
                    </form>
                </div>
            </details>
        </section>
    @endcan

    {{-- Daftar akun --}}
    <section class="ui-card ui-card--gray overflow-hidden">
        <div class="border-b border-[#EEF1ED] px-5 py-5 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="ui-heading">Daftar akun</h3>
                    <p class="ui-sub">{{ number_format($users->total(), 0, ',', '.') }} akun ditemukan.</p>
                </div>
                <span class="ui-chip">Maksimal 20 akun per halaman</span>
            </div>

            <form id="account-search-form" method="GET" action="{{ route('admin.accounts.index') }}" class="mt-5 grid gap-3 md:grid-cols-[minmax(0,1fr)_210px_auto]">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-[1.15rem] h-4 w-4 -translate-y-1/2 text-[#9AA19B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-4-4"/></svg>
                    <input id="account-search-input" name="search" type="search" autocomplete="off" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, email, atau username..." class="ui-input ui-input--soft pl-10">
                    <p class="ui-hint pl-1">Hasil diperbarui otomatis saat mengetik.</p>
                </div>

                <select id="account-status-filter" name="status" class="ui-input ui-input--soft self-start">
                    <option value="">Semua status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Menunggu</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Ditangguhkan</option>
                    <option value="disabled" @selected(($filters['status'] ?? '') === 'disabled')>Dinonaktifkan</option>
                </select>

                <div class="flex gap-2 self-start">
                    <button type="submit" class="ui-btn ui-btn--primary flex-1 md:flex-none">Terapkan</button>
                    <a href="{{ route('admin.accounts.index') }}" class="ui-btn ui-btn--outline">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="ui-table min-w-[850px]">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Role</th>
                        <th>Tanggal dibuat</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $status = $statusPresentation[$user->account_status]
                                ?? ['label' => ucfirst($user->account_status), 'class' => 'ui-badge--muted'];
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="ui-avatar h-10 w-10 text-sm">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[#303832]">{{ $user->name }}</p>
                                        <p class="mt-0.5 text-xs text-[#9AA19B]">{{ $user->email ?: 'Tanpa email' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="font-medium text-[#3F4A41]">{{ $user->username ?: 'Belum dibuat' }}</td>
                            <td>
                                <span class="ui-badge {{ $status['class'] }}"><i></i>{{ $status['label'] }}</span>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($user->getRoleNames() as $role)
                                        <span class="ui-chip">{{ \Illuminate\Support\Str::headline($role) }}</span>
                                    @empty
                                        <span class="text-xs text-[#9AA19B]">Belum ada role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-xs text-[#777A70]">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.accounts.show', $user) }}" class="ui-btn ui-btn--outline ui-btn--sm">
                                    Detail
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center">
                                <span class="ui-avatar mx-auto h-12 w-12">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M19 8v6m-3-3h6"/></svg>
                                </span>
                                <p class="mt-4 font-semibold text-[#303832]">Tidak ada akun ditemukan</p>
                                <p class="mt-1 text-sm text-[#858D86]">Ubah kata pencarian atau filter status.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF1ED] px-5 py-4 sm:px-6">
            <p class="text-xs text-[#858D86]">
                Menampilkan
                <span class="font-semibold text-[#303832]">{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-[#303832]">{{ $users->total() }}</span>
                akun
            </p>
            <div class="text-sm">{{ $users->links() }}</div>
        </div>
    </section>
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
@endsection
