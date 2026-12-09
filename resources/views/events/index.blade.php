@extends('layouts.app')

@section('page-title', 'Kegiatan Sekolah')
@section('page-kicker', 'Katalog kegiatan')
@section('page-description', 'Daftar kegiatan yang dibuat atau ditugaskan kepada akun Anda.')

@section('content')
<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Galeri Sekolah</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Kegiatan sekolah</h2>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">
                Setiap kegiatan memiliki daftar anggota dan penugasan tersendiri. Akses tidak diberikan hanya karena role global.
            </p>
        </div>
        @can('create', App\Models\Event::class)
            <a href="{{ route('events.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800">
                Buat kegiatan
            </a>
        @endcan
    </div>

    <section class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($events as $event)
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $event->status === 'open' ? 'bg-emerald-50 text-emerald-700' : ($event->status === 'archived' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                        {{ match ($event->status) {
                            'draft' => 'Draf',
                            'open' => 'Terbuka',
                            'closed' => 'Ditutup',
                            'archived' => 'Diarsipkan',
                            default => ucfirst($event->status),
                        } }}
                    </span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                        {{ $event->visibility === 'public' ? 'Publik' : 'Internal' }}
                    </span>
                </div>

                <h3 class="mt-4 break-words text-lg font-bold text-slate-900">{{ $event->title }}</h3>
                <p class="mt-2 line-clamp-3 min-h-14 text-sm leading-6 text-slate-500">
                    {{ $event->description ?: 'Belum ada deskripsi kegiatan.' }}
                </p>

                <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    <p>Mulai: {{ $event->starts_at?->format('d M Y, H:i') ?? 'Belum dijadwalkan' }}</p>
                    <p>Anggota aktif: {{ number_format($event->active_members_count, 0, ',', '.') }}</p>
                </div>

                <a href="{{ route('events.show', $event) }}"
                   class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:border-blue-200 hover:bg-blue-50">
                    Lihat kegiatan
                </a>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <h3 class="font-semibold text-slate-800">Belum ada kegiatan yang dapat ditampilkan</h3>
                <p class="mt-2 text-sm text-slate-500">
                    Kegiatan akan muncul setelah dibuat atau setelah akun Anda diberi penugasan.
                </p>
            </div>
        @endforelse
    </section>

    @if ($events->hasPages())
        <div>{{ $events->links() }}</div>
    @endif
</div>
@endsection
