@extends('layouts.app')

@section('page-title', 'Token Aktivasi')
@section('page-kicker', 'Manajemen akun')
@section('page-description', 'Token hanya ditampilkan satu kali pada halaman ini.')

@push('head')
    <meta name="robots" content="noindex, nofollow, noarchive">
@endpush

@section('content')
<div class="mx-auto w-full max-w-2xl space-y-6">
    <nav class="ui-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('admin.accounts.index') }}">Manajemen akun</a>
        <span>/</span>
        <a href="{{ route('admin.accounts.show', $user) }}">Detail akun</a>
        <span>/</span>
        <span aria-current="page">Token aktivasi</span>
    </nav>

    <section class="ui-card ui-card--gold p-6 sm:p-8">
        <div class="flex items-start gap-4">
            <span class="ui-avatar h-12 w-12">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
            </span>
            <div class="min-w-0">
                <p class="ui-kicker">Galeri Sekolah · Aktivasi akun</p>
                <h2 class="mt-1 text-xl font-semibold text-[#292D29] sm:text-2xl">Token aktivasi berhasil diterbitkan</h2>
                <p class="mt-2 text-sm leading-6 text-[#777A70]">
                    Akun untuk <strong class="text-[#303832]">{{ $user->name }}</strong> telah dibuat dengan status pending.
                    Berikan token ini kepada pemilik akun melalui saluran yang aman.
                </p>
            </div>
        </div>

        <div class="ui-callout mt-6 text-sm leading-6" role="note">
            Token ini hanya ditampilkan pada halaman ini. Jangan kirim melalui grup publik,
            jangan masukkan ke URL, dan jangan menyimpan token dalam catatan atau log.
            Token berlaku 24 jam dan hanya dapat digunakan satu kali.
        </div>

        <div class="mt-6">
            <label for="activation-token" class="ui-label">Token aktivasi</label>
            <textarea id="activation-token" readonly rows="3"
                      spellcheck="false"
                      class="ui-input ui-input--soft select-all font-mono"
                      onfocus="this.select()">{{ $token }}</textarea>
            <p class="ui-hint">Klik kolom token untuk memilih seluruh isi, lalu salin.</p>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.accounts.show', $user) }}" class="ui-btn ui-btn--primary">Kembali ke detail akun</a>
            <a href="{{ route('admin.accounts.index') }}" class="ui-btn ui-btn--outline">Daftar akun</a>
        </div>
    </section>
</div>
@endsection
