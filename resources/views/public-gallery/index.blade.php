@extends('public-gallery.layout')

@section('page-title', 'Galeri Publik')
@section('meta-description', 'Lihat dokumentasi kegiatan dan album foto/video yang telah dipublikasikan oleh SMKN 1 Krangkeng.')

@section('content')
<section class="overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-br from-blue-950 via-blue-900 to-indigo-800 px-6 py-10 text-white shadow-sm sm:px-10 sm:py-14">
    <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-200">Dokumentasi resmi sekolah</p>
    <h1 class="mt-3 max-w-3xl text-3xl font-extrabold tracking-tight sm:text-4xl">
        Galeri Sekolah
    </h1>
    <p class="mt-4 max-w-2xl text-sm leading-7 text-blue-100 sm:text-base">
        Dokumentasi kegiatan SMKN 1 Krangkeng dalam bentuk foto dan video yang telah disetujui untuk ditampilkan kepada publik.
    </p>
</section>

<section class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Katalog publik</p>
            <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">Kegiatan dan dokumentasi</h2>
        </div>
        <p class="text-sm text-slate-500">{{ number_format($events->total(), 0, ',', '.') }} kegiatan</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($events as $event)
            <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex min-h-36 flex-col justify-between bg-gradient-to-br from-blue-50 to-indigo-100 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full bg-white/85 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-blue-800">Publik</span>
                        <span class="text-xs font-medium text-slate-500">
                            {{ $event->status === 'open' ? 'Kegiatan terbuka' : 'Dokumentasi kegiatan' }}
                        </span>
                    </div>
                    <div class="mt-5">
                        <p class="text-xs font-semibold text-blue-700">
                            {{ $event->starts_at?->format('d M Y') ?? 'Dokumentasi sekolah' }}
                        </p>
                        <h3 class="mt-1 break-words text-xl font-extrabold tracking-tight text-slate-900">{{ $event->title }}</h3>
                    </div>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <p class="line-clamp-3 min-h-[4.5rem] text-sm leading-6 text-slate-600">
                        {{ $event->description ?: 'Dokumentasi kegiatan SMKN 1 Krangkeng.' }}
                    </p>
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span>{{ $event->albums->count() }} album</span>
                        <span>{{ $event->albums->sum('public_media_count') }} media publik</span>
                    </div>
                    <a href="{{ route('public.gallery.event', $event) }}"
                       class="mt-4 inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800">
                        Lihat dokumentasi
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <h3 class="font-semibold text-slate-900">Belum ada dokumentasi publik</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Kegiatan akan tampil di sini setelah diatur menjadi Publik dan memiliki foto atau video yang telah disetujui serta dipublikasikan.
                </p>
            </div>
        @endforelse
    </div>

    @if ($events->hasPages())
        <div>{{ $events->links() }}</div>
    @endif
</section>
@endsection
