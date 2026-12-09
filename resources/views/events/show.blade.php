@extends('layouts.app')

@section('page-title', 'Detail Kegiatan')
@section('page-kicker', 'Katalog kegiatan')
@section('page-description', 'Informasi, pengelola, dan keanggotaan kegiatan.')

@section('content')
@php
    $statusLabels = [
        'draft' => 'Draf',
        'open' => 'Terbuka',
        'closed' => 'Ditutup',
        'archived' => 'Diarsipkan',
    ];
@endphp

<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('events.index') }}" class="hover:text-blue-700">Kegiatan</a>
            <span>/</span>
            <span class="text-slate-600">Detail kegiatan</span>
        </div>
        <a href="{{ route('events.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Kembali ke daftar
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-5 border-b border-slate-100 bg-gradient-to-r from-white to-slate-50 p-6 sm:flex-row sm:items-start sm:p-7">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $event->status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ $statusLabels[$event->status] ?? ucfirst($event->status) }}
                    </span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                        {{ $event->visibility === 'public' ? 'Publik' : 'Internal' }}
                    </span>
                </div>
                <h2 class="mt-3 break-words text-2xl font-bold tracking-tight text-slate-900">{{ $event->title }}</h2>
                <p class="mt-2 max-w-3xl whitespace-pre-line break-words text-sm leading-6 text-slate-600">{{ $event->description ?: 'Belum ada deskripsi kegiatan.' }}</p>
                <p class="mt-3 text-xs text-slate-400">Dibuat oleh {{ $event->creator?->name ?? 'Administrator' }}</p>
            </div>
        </div>

        <div class="grid min-w-0 gap-4 p-6 sm:grid-cols-2 sm:p-7 xl:grid-cols-3">
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Waktu mulai</p>
                <p class="mt-2 break-words text-sm font-semibold text-slate-800">{{ $event->starts_at?->format('d M Y, H:i') ?? 'Belum dijadwalkan' }}</p>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Waktu selesai</p>
                <p class="mt-2 break-words text-sm font-semibold text-slate-800">{{ $event->ends_at?->format('d M Y, H:i') ?? 'Belum ditentukan' }}</p>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-4">
                <p class="text-xs font-medium text-slate-500">Anggota aktif</p>
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $event->memberships->where('status', 'active')->count() }}</p>
            </div>
        </div>
    </section>

    @can('update', $event)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
            <div class="mb-5">
                <h2 class="text-base font-bold text-slate-900">Pengaturan kegiatan</h2>
                <p class="mt-1 text-sm text-slate-500">Pengelola yang ditugaskan dapat mengubah informasi dan status kegiatan. Hanya administrator yang dapat mengubah visibilitas publik.</p>
            </div>

            <form method="POST" action="{{ route('events.update', $event) }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="event-title" class="mb-2 block text-sm font-semibold text-slate-700">Nama kegiatan</label>
                    <input id="event-title" name="title" value="{{ old('title', $event->title) }}" maxlength="180" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-blue-500">
                </div>

                <div>
                    <label for="event-description" class="mb-2 block text-sm font-semibold text-slate-700">Deskripsi</label>
                    <textarea id="event-description" name="description" rows="3" maxlength="5000"
                              class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-blue-500">{{ old('description', $event->description) }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="event-starts" class="mb-2 block text-sm font-semibold text-slate-700">Waktu mulai</label>
                        <input id="event-starts" type="datetime-local" name="starts_at"
                               value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-3 text-sm outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label for="event-ends" class="mb-2 block text-sm font-semibold text-slate-700">Waktu selesai</label>
                        <input id="event-ends" type="datetime-local" name="ends_at"
                               value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-3 text-sm outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="event-status" class="mb-2 block text-sm font-semibold text-slate-700">Status kegiatan</label>
                        <select id="event-status" name="status" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
                            @foreach ($statusLabels as $status => $label)
                                @if ($status !== 'archived' || $isAdministrator)
                                    <option value="{{ $status }}" @selected(old('status', $event->status) === $status)>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    @if ($isAdministrator)
                        <div>
                            <label for="event-visibility" class="mb-2 block text-sm font-semibold text-slate-700">Visibilitas informasi</label>
                            <select id="event-visibility" name="visibility" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
                                <option value="internal" @selected(old('visibility', $event->visibility) === 'internal')>Internal</option>
                                <option value="public" @selected(old('visibility', $event->visibility) === 'public')>Publik</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-800">Simpan pengaturan</button>
                </div>
            </form>
        </section>
    @endcan

    @if ($canManageMembers)
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Anggota dan penugasan</h2>
                    <p class="mt-1 text-sm text-slate-500">Akses kegiatan diberikan per pengguna dan tidak otomatis mengikuti role global.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    {{ $event->memberships->where('status', 'active')->count() }} aktif
                </span>
            </div>
        </div>

        @if ($canManageMembers)
            <div class="border-b border-slate-100 bg-slate-50/70 p-5 sm:p-6">
                <form method="POST" action="{{ route('events.members.assign', $event) }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-end">
                    @csrf
                    <div class="min-w-0">
                        <label for="user-public-id" class="mb-2 block text-xs font-semibold text-slate-700">Pilih pengguna aktif</label>
                        <select id="user-public-id" name="user_public_id" required
                                class="w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm outline-none focus:border-blue-500">
                            <option value="">Pilih guru atau siswa</option>
                            @foreach ($membershipCandidates as $candidate)
                                <option value="{{ $candidate->public_id }}">
                                    {{ $candidate->name }} · {{ '@'.$candidate->username }} · {{ $candidate->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role))->implode(', ') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if ($isAdministrator)
                        <div>
                            <label for="membership-role" class="mb-2 block text-xs font-semibold text-slate-700">Penugasan</label>
                            <select id="membership-role" name="membership_role" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm outline-none focus:border-blue-500">
                                <option value="contributor">Kontributor</option>
                                <option value="manager">Pengelola</option>
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="membership_role" value="contributor">
                        <div class="rounded-xl bg-white px-3 py-3 text-xs font-semibold text-slate-600">Kontributor</div>
                    @endif
                    <button type="submit" @disabled($membershipCandidates->isEmpty())
                            class="rounded-xl bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
                        Tambahkan
                    </button>
                </form>
                @if ($membershipCandidates->isEmpty())
                    <p class="mt-3 text-xs text-slate-400">Tidak ada calon anggota aktif yang belum ditugaskan.</p>
                @endif
            </div>
        @endif

        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Penugasan</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Ditugaskan</th>
                        @if ($canManageMembers)
                            <th class="px-5 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($event->memberships->sortBy('user.name') as $membership)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-800">{{ $membership->user?->name ?? 'Akun tidak tersedia' }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $membership->user?->username ? '@'.$membership->user->username : '—' }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $membership->membership_role === 'manager' ? 'Pengelola' : 'Kontributor' }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $membership->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $membership->status === 'active' ? 'Aktif' : 'Dicabut' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ $membership->assigned_at?->format('d M Y, H:i') ?? '—' }}
                            </td>
                            @if ($canManageMembers)
                                <td class="px-5 py-3 text-right">
                                    @if ($membership->status === 'active' && ($isAdministrator || $membership->membership_role === 'contributor'))
                                        <form method="POST" action="{{ route('events.members.revoke', [$event, $membership->user]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                Cabut
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-300">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageMembers ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-400">
                                Belum ada anggota kegiatan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>
@endsection
