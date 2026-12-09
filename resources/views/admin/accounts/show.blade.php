@extends('layouts.app')

@section('page-title', 'Detail Akun')
@section('page-kicker', 'Administrasi pengguna')
@section('page-description', 'Identitas, status, verifikasi sekolah, dan riwayat akun.')

@section('content')
@php
    $accountStatuses = [
        'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        'pending' => ['label' => 'Menunggu aktivasi', 'class' => 'bg-amber-50 text-amber-700', 'dot' => 'bg-amber-500'],
        'suspended' => ['label' => 'Ditangguhkan', 'class' => 'bg-orange-50 text-orange-700', 'dot' => 'bg-orange-500'],
        'disabled' => ['label' => 'Dinonaktifkan', 'class' => 'bg-rose-50 text-rose-700', 'dot' => 'bg-rose-500'],
    ];
    $accountStatus = $accountStatuses[$user->account_status] ?? [
        'label' => ucfirst($user->account_status),
        'class' => 'bg-slate-100 text-slate-600',
        'dot' => 'bg-slate-400',
    ];
    $identityStatuses = [
        'pending' => ['label' => 'Menunggu', 'class' => 'bg-amber-50 text-amber-700'],
        'verified' => ['label' => 'Terverifikasi', 'class' => 'bg-emerald-50 text-emerald-700'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'bg-rose-50 text-rose-700'],
        'revoked' => ['label' => 'Dicabut', 'class' => 'bg-slate-100 text-slate-600'],
    ];
@endphp

<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-blue-700">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.accounts.index') }}" class="hover:text-blue-700">Manajemen Akun</a>
            <span>/</span>
            <span class="text-slate-600">Detail akun</span>
        </div>
        <a href="{{ route('admin.accounts.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke daftar
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-white to-slate-50 p-6 sm:p-7">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-xl font-extrabold text-blue-700">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Akun sekolah</p>
                        <h2 class="mt-1 break-words text-xl font-bold text-slate-900 sm:text-2xl">{{ $user->name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ '@'.$user->username }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $user->email ?: 'Tanpa email' }}</p>
                    </div>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold {{ $accountStatus['class'] }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $accountStatus['dot'] }}"></span>
                    {{ $accountStatus['label'] }}
                </span>
            </div>
        </div>

        <div class="grid min-w-0 grid-cols-1 gap-4 p-6 sm:grid-cols-2 sm:p-7 2xl:grid-cols-3">
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Aktivasi</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $user->activated_at?->format('d M Y, H:i') ?? 'Belum aktivasi' }}</p>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Role saat ini</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @forelse ($user->getRoleNames() as $role)
                        <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ \Illuminate\Support\Str::headline($role) }}</span>
                    @empty
                        <span class="text-sm text-slate-500">Belum ada role</span>
                    @endforelse
                </div>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Terdaftar</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</p>
            </div>
        </div>

        @can('users.create')
            @if ($user->account_status === 'pending' && $user->activated_at === null)
                <div class="border-t border-slate-100 bg-amber-50/50 px-6 py-5 sm:px-7">
                    <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Akun belum diaktivasi</h3>
                            <p class="mt-1 text-xs leading-5 text-slate-500">Terbitkan token baru untuk melanjutkan proses aktivasi. Token lama yang belum digunakan akan dibatalkan.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.accounts.activation-token', $user) }}">
                            @csrf
                            <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                                Terbitkan token aktivasi
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </section>

    <section>
        <div class="mb-4">
            <h2 class="text-lg font-bold text-slate-900">Verifikasi identitas sekolah</h2>
            <p class="mt-1 text-sm text-slate-500">Catatan verifikasi menentukan pemberian atau pencabutan role guru dan siswa.</p>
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

                <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Identitas</p>
                            <h3 class="mt-1 text-lg font-bold text-slate-900">{{ $label }}</h3>
                        </div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $identityType === 'teacher' ? 'bg-indigo-50 text-indigo-700' : 'bg-violet-50 text-violet-700' }}">
                            @if ($identityType === 'teacher')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14v7m-4 0h8M4 5h16v7H4z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8 5 4-3 4 3"/>
                                </svg>
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9 12 4l9 5-9 5-9-5Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11v5c3 2 7 2 10 0v-5m4-2v7"/>
                                </svg>
                            @endif
                        </span>
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                            <span class="text-xs font-medium text-slate-500">Pengajuan terakhir</span>
                            @if ($submissionBadge)
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $submissionBadge['class'] }}">{{ $submissionBadge['label'] }}</span>
                            @else
                                <span class="text-xs font-medium text-slate-400">Belum ada</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3">
                            <span class="text-xs font-medium text-slate-500">Keputusan efektif</span>
                            @if ($effectiveBadge)
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $effectiveBadge['class'] }}">{{ $effectiveBadge['label'] }}</span>
                            @else
                                <span class="text-xs font-medium text-slate-400">Belum diverifikasi</span>
                            @endif
                        </div>
                        @if ($effective?->reviewed_at)
                            <p class="text-xs text-slate-400">
                                Keputusan terakhir dicatat {{ \Illuminate\Support\Carbon::parse($effective->reviewed_at)->format('d M Y, H:i') }}.
                            </p>
                        @endif
                    </div>

                    @can('users.verify_school_identity')
                        @if ($latestStatus === 'pending')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold text-slate-700">Keputusan verifikasi</label>
                                    <select name="decision" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                        <option value="verified">Setujui / Verified</option>
                                        <option value="rejected">Tolak / Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-semibold text-slate-700">Metode verifikasi</label>
                                    <select name="verification_method" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="w-full rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 sm:w-auto">
                                    Simpan keputusan
                                </button>
                            </form>
                        @elseif ($effectiveStatus === 'verified')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                <input type="hidden" name="decision" value="revoked">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold text-slate-700">Metode pencatatan pencabutan</label>
                                    <select name="verification_method" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">
                                    Cabut persetujuan
                                </button>
                            </form>
                        @elseif ($canSubmitIdentity)
                            @can('users.create')
                                <form method="POST" action="{{ route('admin.accounts.identity.submit', $user) }}" class="mt-5 space-y-4 border-t border-slate-100 pt-5">
                                    @csrf
                                    <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold text-slate-700">Metode pengajuan</label>
                                        <select name="verification_method" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                            @foreach (config('accounts.verification_methods', []) as $method)
                                                <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                        Ajukan verifikasi {{ strtolower($label) }}
                                    </button>
                                </form>
                            @endcan
                        @endif
                    @endcan
                </article>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <h2 class="text-base font-bold text-slate-900">Riwayat verifikasi identitas</h2>
            <p class="mt-1 text-sm text-slate-500">Catatan pengajuan dan keputusan verifikasi guru maupun siswa.</p>
        </div>
        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3">Pengaju</th>
                        <th class="px-5 py-3">Reviewer</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($identityHistory as $event)
                        @php $eventBadge = $identityStatuses[$event->status] ?? ['label' => ucfirst($event->status), 'class' => 'bg-slate-100 text-slate-600']; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-3 font-medium text-slate-700">{{ ucfirst($event->identity_type) }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $eventBadge['class'] }}">{{ $eventBadge['label'] }}</span></td>
                            <td class="px-5 py-3 text-slate-600">{{ \Illuminate\Support\Str::headline($event->verification_method) }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $event->submitted_by_user_id ?? 'Sistem' }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $event->reviewed_by_user_id ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="font-semibold text-slate-700">Belum ada riwayat verifikasi</p>
                                <p class="mt-1 text-xs text-slate-400">Aktivitas verifikasi akan tercatat di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid min-w-0 gap-5 xl:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Riwayat status akun</h2>
            <p class="mt-1 text-sm text-slate-500">Perubahan status yang tercatat secara permanen.</p>
            <div class="mt-5 space-y-4">
                @forelse ($statusHistory as $event)
                    <div class="flex gap-3">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-blue-500"></span>
                        <div class="min-w-0 flex-1 border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                            <p class="text-sm font-semibold text-slate-800">
                                {{ $event->old_status ? ucfirst($event->old_status) : 'Awal' }}
                                <span class="px-1 text-slate-400">→</span>
                                {{ ucfirst($event->new_status) }}
                            </p>
                            <p class="mt-1 break-words text-xs text-slate-500">{{ $event->reason_code }}</p>
                            <p class="mt-2 text-xs text-slate-400">
                                {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}
                                · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-400">Belum ada riwayat status.</p>
                @endforelse
            </div>
        </section>

        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Riwayat perubahan role</h2>
            <p class="mt-1 text-sm text-slate-500">Pemberian dan pencabutan kewenangan pengguna.</p>
            <div class="mt-5 space-y-4">
                @forelse ($roleHistory as $event)
                    <div class="flex gap-3">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-violet-500"></span>
                        <div class="min-w-0 flex-1 border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                            <p class="text-sm font-semibold text-slate-800">
                                {{ ucfirst($event->event_type) }} · {{ \Illuminate\Support\Str::headline($event->role_name) }}
                            </p>
                            <p class="mt-1 break-words text-xs text-slate-500">{{ $event->reason_code }}</p>
                            <p class="mt-2 text-xs text-slate-400">
                                {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }}
                                · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-400">Belum ada riwayat perubahan role.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
