<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Akun - {{ config('app.name', 'Galeri Sekolah') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
<main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">
                Galeri Sekolah · Administrasi
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Detail Akun</h1>
            <p class="mt-1 text-sm text-slate-600">ID akun: {{ $user->id }}</p>
        </div>
        <a href="{{ route('admin.accounts.index') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">
            Kembali ke daftar
        </a>
    </header>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">{{ $user->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $user->email ?: 'Tanpa email' }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    Username: {{ $user->username ?: 'Belum dibuat' }}
                </p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold">
                {{ ucfirst($user->account_status) }}
            </span>
        </div>

        <div class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
            <div>
                <p class="text-xs uppercase text-slate-500">Aktivasi</p>
                <p class="mt-1 font-medium">
                    {{ $user->activated_at?->format('d-m-Y H:i') ?? 'Belum aktivasi' }}
                </p>
            </div>
            <div>
                <p class="text-xs uppercase text-slate-500">Role saat ini</p>
                <p class="mt-1 font-medium">
                    {{ $user->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role))->implode(', ') ?: 'Belum ada role' }}
                </p>
            </div>
            <div>
                <p class="text-xs uppercase text-slate-500">Terdaftar</p>
                <p class="mt-1 font-medium">{{ $user->created_at?->format('d-m-Y H:i') }}</p>
            </div>
        </div>

        @can('users.create')
            @if ($user->account_status === 'pending' && $user->activated_at === null)
                <form method="POST" action="{{ route('admin.accounts.activation-token', $user) }}"
                      class="mt-5 border-t border-slate-100 pt-5">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                        Terbitkan / perbarui token aktivasi
                    </button>
                    <p class="mt-2 text-xs text-slate-500">
                        Token lama yang belum digunakan akan dibatalkan. Token baru hanya ditampilkan sekali.
                    </p>
                </form>
            @endif
        @endcan
    </section>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Verifikasi identitas sekolah</h2>
        <p class="mt-1 text-sm text-slate-500">
            Persetujuan identitas menentukan pemberian role guru atau siswa.
        </p>

        <div class="mt-5 grid gap-5 md:grid-cols-2">
            @foreach (['teacher' => 'Guru', 'student' => 'Siswa'] as $identityType => $label)
                @php
                    $latestSubmission = $identityHistory->firstWhere('identity_type', $identityType);
                    $effective = $effectiveIdentities[$identityType] ?? null;
                @endphp

                <div class="rounded-xl border border-slate-200 p-4">
                    <h3 class="font-semibold">{{ $label }}</h3>

                    <div class="mt-3 space-y-2 text-sm">
                        <p>
                            Pengajuan terakhir:
                            <strong>{{ $latestSubmission?->status ? ucfirst($latestSubmission->status) : 'Belum ada' }}</strong>
                        </p>
                        <p>
                            Keputusan efektif:
                            <strong>{{ $effective?->status ? ucfirst($effective->status) : 'Belum diverifikasi' }}</strong>
                        </p>
                        @if ($effective?->reviewed_at)
                            <p class="text-xs text-slate-500">
                                Keputusan efektif dicatat: {{ \Illuminate\Support\Carbon::parse($effective->created_at)->format('d-m-Y H:i') }}
                            </p>
                        @endif
                    </div>

                    @can('users.verify_school_identity')
                        @if ($latestSubmission?->status === 'pending')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}"
                                  class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">

                                <div>
                                    <label class="mb-1 block text-xs font-medium">Keputusan</label>
                                    <select name="decision" required
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        <option value="verified">Setujui / Verified</option>
                                        <option value="rejected">Tolak / Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium">Metode verifikasi</label>
                                    <select name="verification_method" required
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit"
                                        class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">
                                    Catat keputusan
                                </button>
                            </form>
                        @elseif ($effective?->status === 'verified')
                            <form method="POST" action="{{ route('admin.accounts.identity.review', $user) }}"
                                  class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                                @csrf
                                <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                <input type="hidden" name="decision" value="revoked">
                                <div>
                                    <label class="mb-1 block text-xs font-medium">Metode pencatatan</label>
                                    <select name="verification_method" required
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        @foreach (config('accounts.verification_methods', []) as $method)
                                            <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit"
                                        class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">
                                    Cabut persetujuan
                                </button>
                            </form>
                        @elseif ($canSubmitIdentity)
                            @can('users.create')
                                <form method="POST"
                                      action="{{ route('admin.accounts.identity.submit', $user) }}"
                                      class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                                    @csrf
                                    <input type="hidden" name="identity_type" value="{{ $identityType }}">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium">Metode pengajuan</label>
                                        <select name="verification_method" required
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                            @foreach (config('accounts.verification_methods', []) as $method)
                                                <option value="{{ $method }}">{{ \Illuminate\Support\Str::headline($method) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit"
                                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">
                                        Ajukan verifikasi {{ strtolower($label) }}
                                    </button>
                                </form>
                            @endcan
                        @endif
                    @endcan
                </div>
            @endforeach
        </div>
    </section>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Riwayat verifikasi identitas</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="border-b text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-2 py-3">Tanggal</th>
                    <th class="px-2 py-3">Jenis</th>
                    <th class="px-2 py-3">Status</th>
                    <th class="px-2 py-3">Metode</th>
                    <th class="px-2 py-3">Pengaju</th>
                    <th class="px-2 py-3">Reviewer</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($identityHistory as $event)
                    <tr>
                        <td class="px-2 py-3">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d-m-Y H:i') }}</td>
                        <td class="px-2 py-3">{{ ucfirst($event->identity_type) }}</td>
                        <td class="px-2 py-3">{{ ucfirst($event->status) }}</td>
                        <td class="px-2 py-3">{{ \Illuminate\Support\Str::headline($event->verification_method) }}</td>
                        <td class="px-2 py-3">{{ $event->submitted_by_user_id ?? '—' }}</td>
                        <td class="px-2 py-3">{{ $event->reviewed_by_user_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-2 py-5 text-center text-slate-500">Belum ada riwayat verifikasi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-6 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Riwayat perubahan status akun</h2>
        <div class="mt-4 space-y-3">
            @forelse ($statusHistory as $event)
                <div class="border-l-2 border-slate-300 pl-4 text-sm">
                    <p class="font-semibold">
                        {{ $event->old_status ? ucfirst($event->old_status) : 'Awal' }}
                        →
                        {{ ucfirst($event->new_status) }}
                    </p>
                    <p class="text-slate-600">{{ $event->reason_code }}</p>
                    <p class="text-xs text-slate-500">
                        {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d-m-Y H:i') }}
                        · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                    </p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada riwayat status.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold">Riwayat perubahan role</h2>
        <div class="mt-4 space-y-3">
            @forelse ($roleHistory as $event)
                <div class="border-l-2 border-slate-300 pl-4 text-sm">
                    <p class="font-semibold">
                        {{ ucfirst($event->event_type) }} · {{ \Illuminate\Support\Str::headline($event->role_name) }}
                    </p>
                    <p class="text-slate-600">{{ $event->reason_code }}</p>
                    <p class="text-xs text-slate-500">
                        {{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d-m-Y H:i') }}
                        · Aktor: {{ $event->actor_user_id ?? 'Sistem' }}
                    </p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada riwayat role.</p>
            @endforelse
        </div>
    </section>
</main>
</body>
</html>
