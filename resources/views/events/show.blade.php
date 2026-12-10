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
                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $event->active_members_count }}</p>
            </div>
        </div>
    </section>


    <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Album dokumentasi</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Kelompokkan dokumentasi foto dan video berdasarkan bagian kegiatan.
                </p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                {{ $event->albums->count() }} album
            </span>
        </div>

        @can('create', [App\Models\Album::class, $event])
            @if (in_array($event->status, ['draft', 'open'], true))
                <form method="POST" action="{{ route('events.albums.store', $event) }}"
                      class="space-y-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                    @csrf

                    <div>
                        <label for="new-album-title" class="mb-2 block text-sm font-semibold text-slate-700">
                            Nama album baru
                        </label>
                        <input id="new-album-title" name="title" maxlength="160" required
                               value="{{ old('title') }}"
                               placeholder="Contoh: Dokumentasi Acara Utama"
                               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">
                        @error('title')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new-album-description" class="mb-2 block text-sm font-semibold text-slate-700">
                            Deskripsi album
                        </label>
                        <textarea id="new-album-description" name="description" rows="2" maxlength="3000"
                                  placeholder="Keterangan isi album (opsional)"
                                  class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                            Buat album
                        </button>
                    </div>
                </form>
            @endif
        @endcan

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($event->albums as $album)
                <article class="min-w-0 rounded-xl border border-slate-200 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full px-3 py-1 text-xs font-semibold
                            {{ $album->status === 'open' ? 'bg-emerald-50 text-emerald-700' : ($album->status === 'archived' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                            {{ match ($album->status) {
                                'draft' => 'Draf',
                                'open' => 'Terbuka',
                                'closed' => 'Ditutup',
                                'archived' => 'Diarsipkan',
                                default => ucfirst($album->status),
                            } }}
                        </span>
                        <span class="text-xs text-slate-400">
                            {{ $album->created_at?->format('d M Y') ?? '—' }}
                        </span>
                    </div>

                    <h3 class="mt-3 break-words text-base font-bold text-slate-900">
                        {{ $album->title }}
                    </h3>
                    <p class="mt-2 min-h-10 whitespace-pre-line break-words text-sm leading-6 text-slate-500">
                        {{ $album->description ?: 'Belum ada deskripsi album.' }}
                    </p>
                    <p class="mt-3 text-xs text-slate-400">
                        Dibuat oleh {{ $album->createdBy?->name ?? 'Pengguna tidak tersedia' }}
                    </p>

                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <span class="text-xs text-slate-500">{{ $album->media_count ?? 0 }} media</span>
                        <a href="{{ route('events.albums.show', [$event, $album]) }}"
                           class="rounded-lg bg-blue-700 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-800">
                            Buka album
                        </a>
                    </div>

                    @can('update', [$album, $event])
                        @if ($event->status !== 'archived')
                            <details class="mt-4 border-t border-slate-100 pt-4">
                                <summary class="cursor-pointer text-sm font-semibold text-blue-700">
                                    Kelola album
                                </summary>

                                <form method="POST"
                                      action="{{ route('events.albums.update', [$event, $album]) }}"
                                      class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Nama album
                                        </label>
                                        <input name="title" value="{{ $album->title }}" maxlength="160" required
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Deskripsi
                                        </label>
                                        <textarea name="description" rows="2" maxlength="3000"
                                                  class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ $album->description }}</textarea>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">
                                            Status album
                                        </label>
                                        <select name="status" required
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                            <option value="draft" @selected($album->status === 'draft')>Draf</option>
                                            <option value="open" @selected($album->status === 'open')>Terbuka</option>
                                            <option value="closed" @selected($album->status === 'closed')>Ditutup</option>
                                            <option value="archived" @selected($album->status === 'archived')>Diarsipkan</option>
                                        </select>
                                        @if ($event->status !== 'open')
                                            <p class="mt-1 text-xs text-amber-700">
                                                Album hanya dapat dibuka ketika kegiatan berstatus Terbuka.
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex justify-end">
                                        <button type="submit"
                                                class="rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-700">
                                            Simpan album
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    @endcan
                </article>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-slate-300 px-5 py-10 text-center">
                    <h3 class="font-semibold text-slate-800">Belum ada album</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Album dokumentasi dapat dibuat oleh pengelola kegiatan.
                    </p>
                </div>
            @endforelse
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
                    {{ $event->active_members_count }} aktif
                </span>
            </div>
        </div>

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

        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Penugasan</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Ditugaskan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">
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
