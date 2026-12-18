@extends('layouts.app')

@section('page-title', 'Import Akun')
@section('page-kicker', 'Manajemen akun')
@section('page-description', 'Unduh template Excel, isi data Guru dan Siswa, lalu simpan lembar Data Akun sebagai CSV UTF-8 untuk diunggah.')

@section('content')
<div class="w-full min-w-0 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="ui-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.accounts.index') }}">Manajemen akun</a>
            <span>/</span>
            <span aria-current="page">Import akun</span>
        </nav>
        <a href="{{ route('admin.accounts.index') }}" class="ui-btn ui-btn--outline ui-btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kembali ke Manajemen Akun
        </a>
    </div>

    <section class="ui-card ui-card--green overflow-hidden">
        <div class="border-b border-[#EEF1ED] p-6 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="ui-step">1</span>
                    <div>
                        <h2 class="text-lg font-semibold text-[#292D29]">Unduh template import akun</h2>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#777A70]">
                            Template Excel memiliki format warna, petunjuk, dan pilihan jenis akun.
                            Isi lembar Data Akun, lalu simpan lembar tersebut sebagai CSV UTF-8 sebelum proses import.
                            Nama dan urutan header harus tetap dipertahankan.
                        </p>
                    </div>
                </div>
                <span class="ui-chip ui-chip--green">Excel (.xlsx) · Maks. 100 akun</span>
            </div>

            <div class="mt-6 sm:pl-10">
                <a href="{{ route('admin.accounts.import.template') }}" class="ui-btn ui-btn--primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/></svg>
                    Unduh template Excel (.xlsx)
                </a>
            </div>
        </div>

        <div class="grid gap-4 p-6 sm:grid-cols-3 sm:p-7">
            <article class="ui-tile">
                <h3 class="text-sm font-semibold text-[#303832]">Nama Lengkap <code class="text-xs text-[#1F5C3D]">(name)</code></h3>
                <p class="mt-2 text-sm leading-6 text-[#777A70]">Nama lengkap Guru atau Siswa. Kolom ini wajib diisi, maksimal 255 karakter.</p>
            </article>
            <article class="ui-tile">
                <h3 class="text-sm font-semibold text-[#303832]">Email <code class="text-xs text-[#1F5C3D]">(email)</code></h3>
                <p class="mt-2 text-sm leading-6 text-[#777A70]">Email harus valid dan belum digunakan. Boleh dikosongkan.</p>
            </article>
            <article class="ui-tile">
                <h3 class="text-sm font-semibold text-[#303832]">Jenis Akun <code class="text-xs text-[#1F5C3D]">(account_type)</code></h3>
                <p class="mt-2 text-sm leading-6 text-[#777A70]">
                    Pilih <code>teacher</code> untuk Guru atau <code>student</code> untuk Siswa melalui dropdown pada template Excel.
                </p>
            </article>
        </div>

        <div class="ui-callout ui-callout--green mx-6 mb-6 sm:mx-7">
            <p class="text-sm font-semibold">Contoh pengisian</p>
            <div class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-[#1F5C3D]">name</p>
                    <p class="mt-1 font-semibold text-[#303832]">Budi Santoso</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-[#1F5C3D]">email</p>
                    <p class="mt-1 font-semibold text-[#303832]">budi@sekolah.sch.id</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-[#1F5C3D]">account_type</p>
                    <p class="mt-1 font-semibold text-[#303832]">teacher</p>
                </div>
            </div>
            <p class="mt-3 text-xs leading-5">Contoh ini hanya panduan. Baris data yang diunggah harus berisi akun sebenarnya.</p>
        </div>
    </section>

    <section class="ui-card ui-card--gold p-6 sm:p-7">
        <div class="flex items-start gap-3">
            <span class="ui-step">2</span>
            <div>
                <h2 class="text-lg font-semibold text-[#292D29]">Simpan sebagai CSV lalu unggah</h2>
                <p class="mt-2 text-sm leading-6 text-[#777A70]">
                    Setelah mengisi lembar Data Akun di Excel, pilih Save As / Simpan Sebagai dan gunakan format
                    <strong>CSV UTF-8</strong>. Unggah file CSV tersebut di bawah. Sistem memvalidasi seluruh isi
                    terlebih dahulu; jika ada satu baris tidak valid, tidak ada akun yang dibuat.
                </p>
            </div>
        </div>

        <div class="mt-5 space-y-3 sm:pl-10">
            <div id="account-import-feedback"
                 class="hidden rounded-xl border px-4 py-3 text-sm"
                 role="status"
                 aria-live="polite"></div>

            @error('file')
                <div class="rounded-xl border border-[#F1C9CC] bg-[#FEF2F2] px-4 py-3 text-sm text-[#9B1C26]" role="alert">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <form id="account-import-form"
              method="POST"
              action="{{ route('admin.accounts.import.store') }}"
              enctype="multipart/form-data"
              class="mt-6 space-y-5 sm:pl-10">
            @csrf

            <div>
                <label for="account-import-file" class="ui-label">Pilih file hasil simpan sebagai CSV UTF-8</label>
                <input id="account-import-file"
                       type="file"
                       name="file"
                       accept=".csv,text/csv"
                       required
                       class="ui-file">
                <p class="ui-hint">Format CSV UTF-8, ukuran maksimal 5 MB, maksimal 100 akun. Pemisah koma dan titik koma didukung.</p>
            </div>

            <button id="account-import-submit" type="submit" class="ui-btn ui-btn--primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L8 8m4-4 4 4M4 16v4h16v-4"/></svg>
                Unggah dan buat akun
            </button>
        </form>
    </section>

    <section class="ui-callout">
        <h2 class="ui-heading ui-heading--gold !text-[#6D5409]">Alur keamanan akun</h2>
        <ul class="mt-3 list-inside list-disc space-y-1 text-sm leading-6">
            <li>Akun yang diimpor dibuat dengan status pending dan belum memiliki role.</li>
            <li>Pengajuan identitas Guru/Siswa dicatat sebagai menunggu verifikasi sekolah.</li>
            <li>Setelah impor berhasil, browser mengunduh CSV berisi token aktivasi. Token berlaku 24 jam dan harus dibagikan secara pribadi kepada pemilik akun.</li>
            <li>Role dan status aktif hanya diberikan melalui proses verifikasi identitas yang sudah tersedia.</li>
        </ul>
    </section>
</div>

<script>
(() => {
    const form = document.getElementById('account-import-form');
    const feedback = document.getElementById('account-import-feedback');
    const submitButton = document.getElementById('account-import-submit');

    if (!form || !feedback || !submitButton) {
        return;
    }

    const showFeedback = (type, message) => {
        feedback.className = 'whitespace-pre-line rounded-xl border px-4 py-3 text-sm ' + (
            type === 'success'
                ? 'border-[#CFE3D6] bg-[#E7F4ED] text-[#1F5C3D]'
                : 'border-[#F1C9CC] bg-[#FEF2F2] text-[#9B1C26]'
        );
        feedback.textContent = message;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submitButton.disabled) {
            return;
        }

        submitButton.disabled = true;
                const originalButtonHtml = submitButton.innerHTML;
        submitButton.textContent = 'Memproses import...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const contentType = response.headers.get('content-type') || '';

            if (response.ok && contentType.includes('text/csv')) {
                const blob = await response.blob();

                if (blob.size === 0) {
                    throw new Error('File token aktivasi kosong. Periksa hasil import sebelum mencoba lagi.');
                }

                const disposition = response.headers.get('content-disposition') || '';
                const filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
                const filename = filenameMatch
                    ? filenameMatch[1]
                    : 'Token_Aktivasi_Import_Akun.csv';

                const downloadUrl = URL.createObjectURL(blob);
                const downloadLink = document.createElement('a');
                downloadLink.href = downloadUrl;
                downloadLink.download = filename;
                document.body.appendChild(downloadLink);
                downloadLink.click();
                downloadLink.remove();
                window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1500);

                const importedCount = response.headers.get('X-Import-Count') || '0';
                showFeedback(
                    'success',
                    'Import berhasil. ' + importedCount + ' akun dibuat. File token aktivasi sudah diunduh. Simpan file token tersebut dan jangan unggah ulang file yang sama.'
                );
                form.reset();
                return;
            }

            const payload = contentType.includes('application/json')
                ? await response.json()
                : null;

            const validationMessages = payload && payload.errors
                ? Object.values(payload.errors).flat()
                : [];

            const validationSummary = validationMessages.length
                ? validationMessages.slice(0, 5).join('\n')
                    + (validationMessages.length > 5
                        ? '\nDan ' + (validationMessages.length - 5) + ' kesalahan lainnya.'
                        : '')
                : '';

            const message = validationSummary
                || payload?.message
                || (response.redirected
                    ? 'Sesi login mungkin sudah berakhir. Muat ulang halaman lalu login kembali.'
                    : 'Import gagal. Tidak ada akun yang dinyatakan berhasil dibuat. Periksa file dan coba lagi.');

            showFeedback('error', message);
        } catch (error) {
            showFeedback(
                'error',
                error instanceof Error
                    ? error.message
                    : 'Terjadi kesalahan saat mengirim file. Periksa koneksi dan status akun sebelum mencoba ulang.'
            );
        } finally {
            submitButton.disabled = false;
                        submitButton.innerHTML = originalButtonHtml;
        }
    });
})();
</script>
@endsection
