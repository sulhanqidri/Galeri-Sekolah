@extends('layouts.app')

@section('page-title', 'Detail Akun')
@section('page-kicker', 'Administrasi pengguna')
@section('page-description', 'Identitas, status, verifikasi sekolah, dan riwayat akun.')

@section('content')
@php
    $accountStatuses = [
        'active' => ['label' => 'Aktif', 'class' => 'ui-badge--active'],
        'pending' => ['label' => 'Menunggu aktivasi', 'class' => 'ui-badge--pending'],
        'suspended' => ['label' => 'Ditangguhkan', 'class' => 'ui-badge--suspended'],
        'disabled' => ['label' => 'Dinonaktifkan', 'class' => 'ui-badge--disabled'],
    ];
    $accountStatus = $accountStatuses[$user->account_status] ?? [
        'label' => ucfirst($user->account_status),
        'class' => 'ui-badge--muted',
    ];
    $identityStatuses = [
        'pending' => ['label' => 'Menunggu', 'class' => 'ui-badge--pending'],
        'verified' => ['label' => 'Terverifikasi', 'class' => 'ui-badge--active'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'ui-badge--disabled'],
        'revoked' => ['label' => 'Dicabut', 'class' => 'ui-badge--muted'],
    ];
@endphp

<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="ui-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.accounts.index') }}">Manajemen akun</a>
            <span>/</span>
            <span aria-current="page">Detail akun</span>
        </nav>
        <a href="{{ route('admin.accounts.index') }}" class="ui-btn ui-btn--outline ui-btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke daftar
        </a>
    </div>

    <section class="ui-card ui-card--green overflow-hidden">
        <div class="border-b border-[#EEF1ED] bg-gradient-to-r from-white to-[#F3F8F4] p-6 sm:p-7">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="ui-avatar h-14 w-14 text-xl">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="ui-kicker">Akun sekolah</p>
                        <h2 class="mt-1 break-words text-xl font-semibold text-[#292D29] sm:text-2xl">{{ $user->name }}</h2>
                        <p class="mt-1 text-sm text-[#777A70]">{{ '@'.$user->username }}</p>
                        <p class="mt-0.5 text-sm text-[#777A70]">{{ $user->email ?: 'Tanpa email' }}</p>
                    </div>
                </div>

                <span class="ui-badge {{ $accountStatus['class'] }} w-fit"><i></i>{{ $accountStatus['label'] }}</span>
            </div>
        </div>

        <div class="grid min-w-0 grid-cols-1 gap-4 p-6 sm:grid-cols-2 sm:p-7 2xl:grid-cols-3">
            <div class="ui-tile min-w-0">
                <p class="ui-tile-label">Aktivasi</p>
                <p class="ui-tile-value">{{ $user->activated_at?->format('d M Y, H:i') ?? 'Belum aktivasi' }}</p>
            </div>
            <div class="ui-tile min-w-0">
                <p class="ui-tile-label">Role saat ini</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @forelse ($user->getRoleNames() as $role)
                        <span class="ui-chip ui-chip--green">{{ \Illuminate\Support\Str::headline($role) }}</span>
                    @empty
                        <span class="text-sm text-[#858D86]">Belum ada role</span>
                    @endforelse
                </div>
            </div>
            <div class="ui-tile min-w-0">
                <p class="ui-tile-label">Terdaftar</p>
                <p class="ui-tile-value">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</p>
            </div>
        </div>

        @can('users.create')
            @if ($user->account_status === 'pending' && $user->activated_at === null)
                <div class="border-t border-[#F0DE9C] bg-[#FFFAE8] px-6 py-5 sm:px-7">
                    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="ui-heading ui-heading--gold">Akun belum diaktivasi</h3>
                            <p class="ui-sub">Terbitkan token baru untuk melanjutkan proses aktivasi. Token lama yang belum digunakan akan dibatalkan.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.accounts.activation-token', $user) }}">
                            @csrf
                            <button type="submit" class="ui-btn ui-btn--primary">Terbitkan token aktivasi</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </section>

    <section>
        <div class="mb-4">
            <h3 class="ui-heading ui-heading--gold">Verifikasi identitas sekolah</h3>
            <p class="ui-sub">Catatan verifikasi menentukan pemberian atau pencabutan role guru dan siswa.</p>
        </div>

        <div class="grid min-w-0 gap-5 xl:grid-cols-2">
            @foreach (['teacher' => 'Guru', 'student' => 'Siswa'] as $identityType => $label)
                @php
                    $latestSubmission = $identityHistory->firstWhere('identity_type', $identityType);
                    $effective = $effectiveIdentities[$identityType] ?? null;
                    $latestStatus = $latestSubmission?->status;
                    $effectiveStatus = $effective?->status;
                    $submissionBadge = $identityStatuses[$latestStatus] ?? null;
                    $effectiveBadge = $identityStatuses[$effectiveStatus] ?? null;
                @endphp

                <article class="ui-card {{ $identityType === 'teacher' ? 'ui-card--green' : 'ui-card--gold' }} min-w-0 p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="ui-kicker">Identitas</p>
                            <h4 class="mt-1 text-lg font-semibold text-[#292D29]">{{ $label }}</h4>
                        </div>
                        <span class="ui-avatar h-10 w-10">
                            @if ($identityType === 'teacher')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 14v7m-4 0h8M4 5h16v7H4z"/><path d="m8 5 4-3 4 3"/></svg>
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9 12 4l9 5-9 5-9-5Z"/><path d="M7 11v5c3 2 7 2 10 0v-5m4-2v7"/></svg>
                            @endif
                        </span>
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="ui-tile flex flex-wrap items-center justify-between gap-2 !py-3">
                            <span class="ui-tile-label">Pengajuan terakhir</span>
                            @if ($submissionBadge)
                                <span class="ui-badge {{ $submissionBadge['class'] }}">{{ $submissionBadge['label'] }}</span>
                            @else
                                <span class="text-xs font-medium text-[#9AA19B]">Belum ada</span>
                            @endif
                        </div>
                        <div class="ui-tile flex flex-wrap items-center justify-between gap-2 !py-3">
                            <span class="ui-tile-label">Keputusan efektif</span>
                            @if ($effectiveBadge)
                                <span class="ui-badge {{ $effectiveBadge['class'] }}">{{ $effectiveBadge['label'] }}</span>
                            @else
                                <span class="text-xs font-medium text-[#9AA19B]">Belum diverifikasi</span>
                            @endif
                        </div>
                        @if ($effective?->reviewed_at)
                            <p class="text-xs text-[#9AA19B]">
                                Keputusan terakhir dicatat {{ \Illuminate\Support\Carbon::parse($effective->reviewed_at)->format('d M Y, H:i') }}.
                            </p>
                        @endif
                    </div>

                    @can('users.verify_school_identity')
                        @if ($latestStatus === 'pending')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}" class="mt-5 space-y-4 border-t border-[#EEF1ED] pt-5">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                <div>
                                    <label class="ui-label">Keputusan verifikasi</label>
                                    <select name="decision" required class="ui-input">
                                        <option value="verified">Setujui / Verified</option>
                                        <option value="rejected">Tolak / Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="ui-label">Metode verifikasi</label>
                                    <select name="verification_method" required class="ui-input">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="ui-btn ui-btn--primary w-full sm:w-auto">Simpan keputusan</button>
                            </form>
                        @elseif ($effectiveStatus === 'verified')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}" class="mt-5 space-y-4 border-t border-[#EEF1ED] pt-5">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                <input type="hidden" name="decision" value="revoked">
                                <div>
                                    <label class="ui-label">Metode pencatatan pencabutan</label>
                                    <select name="verification_method" required class="ui-input">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="ui-btn ui-btn--danger">Cabut persetujuan</button>
                            </form>
                        @elseif ($canSubmitIdentity)
                            @can('users.create')
                                <form method="POST" action="{{ route('admin.accounts.identity.submit', $user) }}" class="mt-5 space-y-4 border-t border-[#EEF1ED] pt-5">
                                    @csrf
                                    <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                    <div>
                                        <label class="ui-label">Metode pengajuan</label>
                                        <select name="verification_method" required class="ui-input">
                                            @foreach (config('accounts.verification_methods', []) as $method)
                                                <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="ui-btn ui-btn--outline">Ajukan verifikasi {{ strtolower($label) }}</button>
                                </form>
                            @endcan
                        @endif
                    @endcan
                </article>
            @endforeach
        </div>
    </section>

    <section class="ui-card ui-card--gray overflow-hidden">
        <div class="border-b border-[#EEF1ED] px-5 py-5 sm:px-6">
            <h3 class="ui-heading">Riwayat verifikasi identitas</h3>
            <p class="ui-sub">Catatan pengajuan dan keputusan verifikasi guru maupun siswa.</p>
        </div>
        <div class="min-w-0 overflow-x-auto">
            <table class="ui-table min-w-[720px]">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Metode</th>
                        <th>Pengaju</th>
                        <th>Reviewer</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($identityHistory as $event)
                        @php $eventBadge = $identityStatuses[$event->status] ?? ['label' => ucfirst($event->status), 'class' => 'ui-badge--muted']; @endphp
                        <tr>
                            <td class="whitespace-nowrap text-xs text-[#777A70]">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}</td>
                            <td class="font-medium text-[#3F4A41]">{{ ucfirst($event->identity_type) }}</td>
                            <td><span class="ui-badge {{ $eventBadge['class'] }}">{{ $eventBadge['label'] }}</span></td>
                            <td class="text-[#4B544C]">{{ \Illuminate\Support\Str::headline($event->verification_method) }}</td>
                            <td class="text-[#777A70]">{{ $event->submitted_by_user_id ?? 'Sistem' }}</td>
                            <td class="text-[#777A70]">{{ $event->reviewed_by_user_id ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <p class="font-semibold text-[#303832]">Belum ada riwayat verifikasi</p>
                                <p class="mt-1 text-xs text-[#9AA19B]">Aktivitas verifikasi akan tercatat di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid min-w-0 gap-5 xl:grid-cols-2">
        <section class="ui-card ui-card--green min-w-0 p-5 sm:p-6">
            <h3 class="ui-heading">Riwayat status akun</h3>
            <p class="ui-sub">Perubahan status yang tercatat secara permanen.</p>
            <ol class="ui-timeline mt-5">
                @forelse ($statusHistory as $event)
                    <li>
                        <p class="text-sm font-semibold text-[#303832]">
                            {{ $event->old_status ? ucfirst($event->old_status) : 'Awal' }}
                            <span class="px-1 text-[#9AA19B]">→</span>
                            {{ ucfirst($event->new_status) }}
                        </p>
                        <p class="mt-1 break-words text-xs text-[#777A70]">{{ $event->reason_code }}</p>
                        <p class="mt-1.5 text-xs text-[#9AA19B]">
                            {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}
                            · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                        </p>
                    </li>
                @empty
                    <li class="!pl-0 before:hidden after:hidden"><p class="ui-tile py-8 text-center text-sm text-[#9AA19B]">Belum ada riwayat status.</p></li>
                @endforelse
            </ol>
        </section>

        <section class="ui-card ui-card--gold min-w-0 p-5 sm:p-6">
            <h3 class="ui-heading ui-heading--gold">Riwayat perubahan role</h3>
            <p class="ui-sub">Pemberian dan pencabutan kewenangan pengguna.</p>
            <ol class="ui-timeline ui-timeline--gold mt-5">
                @forelse ($roleHistory as $event)
                    <li>
                        <p class="text-sm font-semibold text-[#303832]">
                            {{ ucfirst($event->event_type) }} · {{ \Illuminate\Support\Str::headline($event->role_name) }}
                        </p>
                        <p class="mt-1 break-words text-xs text-[#777A70]">{{ $event->reason_code }}</p>
                        <p class="mt-1.5 text-xs text-[#9AA19B]">
                            {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}
                            · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                        </p>
                    </li>
                @empty
                    <li class="!pl-0 before:hidden after:hidden"><p class="ui-tile py-8 text-center text-sm text-[#9AA19B]">Belum ada riwayat perubahan role.</p></li>
                @endforelse
            </ol>
        </section>
    </div>
</div>
@endsection
