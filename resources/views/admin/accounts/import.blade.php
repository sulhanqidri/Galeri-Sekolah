@extends('layouts.app')

@section('page-title', 'Import Akun')
@section('page-kicker', 'Manajemen akun')
@section('page-description', 'Siapkan data pengguna sekolah melalui template spreadsheet.')

@section('content')
<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.accounts.index') }}" class="hover:text-blue-700">Manajemen Akun</a>
            <span>/</span>
            <span class="text-slate-600">Import Akun</span>
        </div>
        <a href="{{ route('admin.accounts.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Kembali ke Manajemen Akun
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Template Import Akun</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                        Unduh template Excel, isi data Guru, Siswa, dan Staff, lalu simpan sebagai berkas .xlsx.
                        Jangan mengubah nama kolom pada baris header.
                    </p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                    Format XLSX
                </span>
            </div>

            <a href="{{ route('admin.accounts.import.template') }}"
               class="mt-6 inline-flex items-center gap-2 rounded-xl bg-indigo-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-800">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/>
                </svg>
                Unduh Template Excel
            </a>
        </div>

        <div class="grid gap-4 p-6 sm:grid-cols-3 sm:p-7">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Sheet Import Akun</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Isi nama lengkap, email (opsional), dan jenis akun pada baris data setelah header.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Sheet Panduan</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Berisi aturan pengisian, nilai kolom, serta hal yang perlu diperhatikan sebelum import.
                </p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-bold text-slate-900">Sheet Referensi</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Daftar jenis akun: teacher, student, dan staff beserta status dukungannya.
                </p>
            </article>
        </div>
    </section>

    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
        <h2 class="text-sm font-bold text-amber-900">Catatan kesiapan import</h2>
        <p class="mt-2 text-sm leading-6 text-amber-800">
            Saat ini halaman ini menyediakan template untuk persiapan data. Proses unggah dan pembuatan akun massal belum diaktifkan.
            Role Staff juga belum tersedia pada sistem saat ini, sehingga baris dengan account_type staff belum dapat diproses.
            Akun Guru dan Siswa tetap mengikuti alur aktivasi dan verifikasi identitas sekolah.
        </p>
    </section>
</div>
@endsection
