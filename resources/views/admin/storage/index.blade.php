@extends('layouts.app')

@section('page-title', 'Penggunaan Storage')
@section('page-kicker', 'Administrasi')
@section('page-description', 'Pantau kapasitas dan penggunaan penyimpanan media Galeri Sekolah.')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[#C9DFD0] bg-[#F0F8F2] px-4 py-3 text-sm text-[#245B39]">
            {{ session('status') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-[#DCE3DD] bg-white shadow-sm">
        <div class="border-b border-[#E8ECE7] p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#E7F0FF] text-[#315FAD]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path stroke-linecap="round" d="M4 5v14c0 1.66 3.58 3 8 3s8-1.34 8-3V5M4 12c0 1.66 3.58 3 8 3s8-1.34 8-3"/></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#303832]">Kapasitas penyimpanan aplikasi</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-5 text-[#7B837B]">Lihat ruang media yang sudah digunakan, dipesan, dan masih tersedia.</p>
                    </div>
                </div>
                @if ($usageState === 'critical')
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#FCE9E7] px-3 py-1.5 text-xs font-semibold text-[#A2382D]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#C64D42]"></span>Kritis · hampir penuh
                    </span>
                @elseif ($usageState === 'warning')
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#FFF5DD] px-3 py-1.5 text-xs font-semibold text-[#8A6415]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#D5A23C]"></span>Perlu diperhatikan
                    </span>
                @else
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#E7F4ED] px-3 py-1.5 text-xs font-semibold text-[#1F5C3D]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#27865B]"></span>Kondisi normal
                    </span>
                @endif
            </div>

            <div class="mt-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-3xl font-bold tracking-tight text-[#303832] sm:text-4xl">{{ $usedLabel }}</p>
                        <p class="mt-1 text-xs text-[#858D86]">Ruang yang sudah dipakai dari {{ $quotaLabel }}</p>
                    </div>
                    <div class="rounded-xl {{ $usageState === 'critical' ? 'bg-[#FCE9E7] text-[#A2382D]' : ($usageState === 'warning' ? 'bg-[#FFF5DD] text-[#8A6415]' : 'bg-[#E7F4ED] text-[#1F5C3D]') }} px-3 py-2 text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-wide opacity-75">Terpakai + reservasi</p>
                        <p class="text-lg font-bold tabular-nums">{{ number_format($usagePercentage, 1) }}%</p>
                    </div>
                </div>
                <div class="mt-4 h-3.5 overflow-hidden rounded-full bg-[#EEF1ED]" role="progressbar" aria-label="Kapasitas storage teralokasi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($usagePercentage) }}">
                    <div class="h-full rounded-full transition-all {{ $usageState === 'critical' ? 'bg-[#C64D42]' : ($usageState === 'warning' ? 'bg-[#D5A23C]' : 'bg-[#27865B]') }}" style="width: {{ $usagePercentage }}%"></div>
                </div>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 text-[#657066]"><span class="h-2 w-2 rounded-full bg-[#27865B]"></span>Terpakai {{ $usedLabel }}</span>
                    <span class="inline-flex items-center gap-1.5 text-[#657066]"><span class="h-2 w-2 rounded-full bg-[#8B70C9]"></span>Reservasi {{ $reservedLabel }}</span>
                    <span class="inline-flex items-center gap-1.5 text-[#657066]"><span class="h-2 w-2 rounded-full bg-[#DCE5DD]"></span>Tersedia {{ $remainingLabel }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-px bg-[#E8ECE7] sm:grid-cols-4">
            <div class="min-w-0 bg-[#F4F8FF] p-4 sm:p-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#E2ECFF] text-[#315FAD]">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path stroke-linecap="round" d="M4 5v14c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/></svg>
                </span>
                <p class="mt-3 text-xs font-medium text-[#66758D]">Total kuota</p>
                <p class="mt-1 break-words text-lg font-bold text-[#294D89] sm:text-xl">{{ $quotaLabel }}</p>
            </div>
            <div class="min-w-0 bg-[#FFF8EC] p-4 sm:p-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FCECCB] text-[#A56A13]">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M7 9h.01M3 10h18"/></svg>
                </span>
                <p class="mt-3 text-xs font-medium text-[#8B7147]">Storage terpakai</p>
                <p class="mt-1 break-words text-lg font-bold text-[#915B12] sm:text-xl">{{ $usedLabel }}</p>
            </div>
            <div class="min-w-0 bg-[#F7F3FF] p-4 sm:p-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EAE1FF] text-[#7353B5]">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                </span>
                <p class="mt-3 text-xs font-medium text-[#796B99]">Reservasi aktif</p>
                <p class="mt-1 break-words text-lg font-bold text-[#64469F] sm:text-xl">{{ $reservedLabel }}</p>
                <p class="mt-0.5 text-[11px] text-[#8A7DA6]">{{ number_format($activeReservations) }} proses</p>
            </div>
            <div class="min-w-0 bg-[#EFF9F2] p-4 sm:p-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#D9F0E0] text-[#267247]">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                </span>
                <p class="mt-3 text-xs font-medium text-[#5C8068]">Sisa kapasitas</p>
                <p class="mt-1 break-words text-lg font-bold text-[#21613D] sm:text-xl">{{ $remainingLabel }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#DCE3DD] bg-white shadow-sm">
        <div class="border-b border-[#E8ECE7] p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#EDEAFF] text-[#6553AE]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M7 8h.01M7 12h.01M7 16h.01M11 8h8M11 12h8M11 16h4"/></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#303832]">Kondisi disk server</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-5 text-[#7B837B]">Menunjukkan ruang filesystem VPS yang digunakan seluruh aplikasi dan file server.</p>
                    </div>
                </div>
                @if (! $serverDisk['available'])
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#FCE9E7] px-3 py-1.5 text-xs font-semibold text-[#A2382D]">Tidak tersedia</span>
                @elseif ($serverDisk['state'] === 'critical')
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#FCE9E7] px-3 py-1.5 text-xs font-semibold text-[#A2382D]"><span class="h-1.5 w-1.5 rounded-full bg-[#C64D42]"></span>Kritis · hampir penuh</span>
                @elseif ($serverDisk['state'] === 'warning')
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#FFF5DD] px-3 py-1.5 text-xs font-semibold text-[#8A6415]"><span class="h-1.5 w-1.5 rounded-full bg-[#D5A23C]"></span>Perlu diperhatikan</span>
                @else
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-[#E7F4ED] px-3 py-1.5 text-xs font-semibold text-[#1F5C3D]"><span class="h-1.5 w-1.5 rounded-full bg-[#27865B]"></span>Kondisi normal</span>
                @endif
            </div>
        </div>

        @if ($serverDisk['available'])
            <div class="p-5 sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-3xl font-bold tracking-tight text-[#303832] sm:text-4xl">{{ $serverDiskUsedLabel }}</p>
                        <p class="mt-1 text-xs text-[#858D86]">Ruang fisik terpakai dari {{ $serverDiskTotalLabel }}</p>
                    </div>
                    <div class="rounded-xl {{ $serverDisk['state'] === 'critical' ? 'bg-[#FCE9E7] text-[#A2382D]' : ($serverDisk['state'] === 'warning' ? 'bg-[#FFF5DD] text-[#8A6415]' : 'bg-[#E7F4ED] text-[#1F5C3D]') }} px-3 py-2 text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-wide opacity-75">Penggunaan disk</p>
                        <p class="text-lg font-bold tabular-nums">{{ number_format($serverDisk['usage_percentage'], 1) }}%</p>
                    </div>
                </div>
                <div class="mt-4 h-3.5 overflow-hidden rounded-full bg-[#EEF1ED]" role="progressbar" aria-label="Penggunaan disk fisik VPS" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($serverDisk['usage_percentage']) }}">
                    <div class="h-full rounded-full {{ $serverDisk['state'] === 'critical' ? 'bg-[#C64D42]' : ($serverDisk['state'] === 'warning' ? 'bg-[#D5A23C]' : 'bg-[#6553AE]') }}" style="width: {{ $serverDisk['usage_percentage'] }}%"></div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-3 sm:gap-3">
                    <div class="flex min-w-0 items-center gap-3 rounded-xl bg-[#F3F1FF] p-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#E4DFFF] text-[#6553AE]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M7 8h.01M7 12h.01M7 16h.01"/></svg>
                        </span>
                        <div class="min-w-0"><p class="text-xs text-[#746A96]">Total filesystem</p><p class="mt-0.5 break-words text-base font-bold text-[#51428B]">{{ $serverDiskTotalLabel }}</p></div>
                    </div>
                    <div class="flex min-w-0 items-center gap-3 rounded-xl bg-[#FFF5EB] p-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FFE7D0] text-[#B66A27]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg>
                        </span>
                        <div class="min-w-0"><p class="text-xs text-[#9A744F]">Ruang terpakai</p><p class="mt-0.5 break-words text-base font-bold text-[#98571E]">{{ $serverDiskUsedLabel }}</p></div>
                    </div>
                    <div class="flex min-w-0 items-center gap-3 rounded-xl bg-[#EFF9F2] p-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#D9F0E0] text-[#267247]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </span>
                        <div class="min-w-0"><p class="text-xs text-[#5C8068]">Ruang tersedia</p><p class="mt-0.5 break-words text-base font-bold text-[#21613D]">{{ $serverDiskFreeLabel }}</p></div>
                    </div>
                </div>
            </div>
        @else
            <div role="alert" class="m-5 rounded-xl border border-[#F0D0CC] bg-[#FFF5F3] px-4 py-3 text-sm text-[#963C33] sm:m-6">
                Kapasitas disk VPS tidak dapat dibaca. Periksa lokasi filesystem media dan hak akses aplikasi.
            </div>
        @endif

        <div class="border-t border-[#E8ECE7] bg-[#FAFBF9] px-5 py-3 sm:px-6">
            <p class="text-xs leading-5 text-[#858D86]">
                Berbeda dari kuota upload internal aplikasi. Angka ini mencakup seluruh file pada filesystem yang sama, termasuk aplikasi, database, backup, dan log. Peringatan dimulai pada {{ number_format($serverDisk['warning_percentage'] ?? 80, 0) }}% dan status kritis pada {{ number_format($serverDisk['critical_percentage'] ?? 90, 0) }}%.
            </p>
        </div>
    </section>

    <section class="grid gap-4 xl:grid-cols-[1.1fr_.9fr]">
        <div class="overflow-hidden rounded-2xl border border-[#DCE3DD] bg-white shadow-sm">
            <div class="border-b border-[#E8ECE7] p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EEF3FF] text-[#456CB7]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#303832]">Isi penyimpanan</h2>
                        <p class="mt-1 text-sm text-[#7B837B]">Kenali jenis file dan status pemrosesannya.</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5">
                <div class="rounded-xl border border-[#DCE7FF] bg-[#F4F7FF] p-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#E1EAFF] text-[#456CB7]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg>
                        </span>
                        <span class="rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-[#456CB7]">{{ number_format($imageCount) }} foto</span>
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-[#687FAE]">Foto</p>
                    <p class="mt-1 break-words text-2xl font-bold text-[#345995]">{{ $imageBytesLabel }}</p>
                    <p class="mt-1 text-xs text-[#7183A5]">Ukuran seluruh file foto</p>
                </div>

                <div class="rounded-xl border border-[#E7DFFF] bg-[#F8F4FF] p-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#EBDFFF] text-[#8057B4]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="13" height="14" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m16 10 5-3v10l-5-3"/></svg>
                        </span>
                        <span class="rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-[#8057B4]">{{ number_format($videoCount) }} video</span>
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-[#8A75A8]">Video</p>
                    <p class="mt-1 break-words text-2xl font-bold text-[#704A9F]">{{ $videoBytesLabel }}</p>
                    <p class="mt-1 text-xs text-[#8B7AA4]">Ukuran seluruh file video</p>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-px border-t border-[#E8ECE7] bg-[#E8ECE7]">
                <div class="min-w-0 bg-white p-3 sm:p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#EAF5EE] text-[#28734A]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/></svg>
                    </span>
                    <p class="mt-2 text-[10px] leading-4 text-[#7B837B] sm:text-xs">Total media</p>
                    <p class="mt-0.5 text-lg font-bold text-[#286342]">{{ number_format($totalMedia) }}</p>
                </div>
                <div class="min-w-0 bg-white p-3 sm:p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#FFF5DD] text-[#A66E19]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                    </span>
                    <p class="mt-2 text-[10px] leading-4 text-[#7B837B] sm:text-xs">Diproses</p>
                    <p class="mt-0.5 text-lg font-bold text-[#946117]">{{ number_format($processingCount) }}</p>
                </div>
                <div class="min-w-0 bg-white p-3 sm:p-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#FCE9E7] text-[#A2382D]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2.8 20h18.4L12 3Z"/><path stroke-linecap="round" d="M12 9v5m0 3h.01"/></svg>
                    </span>
                    <p class="mt-2 text-[10px] leading-4 text-[#7B837B] sm:text-xs">Gagal</p>
                    <p class="mt-0.5 text-lg font-bold {{ $failedCount > 0 ? 'text-[#A2382D]' : 'text-[#47534A]' }}">{{ number_format($failedCount) }}</p>
                </div>
            </div>
        </div>

        @can('storage.quota.manage')
            <div class="rounded-2xl border border-[#DCE3DD] bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FFF5DD] text-[#98691B]">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2M3 12h2m14 0h2M5.6 5.6 7 7m10 10 1.4 1.4m0-12.8L17 7M7 17l-1.4 1.4"/><circle cx="12" cy="12" r="4"/></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#303832]">Atur kapasitas</h2>
                        <p class="mt-1 text-xs leading-5 text-[#7B837B]">Khusus Admin dengan izin pengelolaan kuota.</p>
                    </div>
                </div>
                <p class="mt-4 text-sm leading-5 text-[#7B837B]">Ubah batas internal penyimpanan aplikasi. Pengaturan ini tidak mengubah paket atau kapasitas Cloudflare.</p>

                <form method="POST" action="{{ route('admin.storage.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="quota_gib" class="mb-1.5 block text-sm font-medium text-[#465047]">Kapasitas baru (GiB)</label>
                        <input id="quota_gib" name="quota_gib" type="number" min="0.01" max="1024" step="0.01"
                               value="{{ old('quota_gib', $quotaGib) }}" required
                               class="min-h-11 w-full rounded-xl border border-[#D9E1DA] bg-white px-3.5 py-2 text-sm text-[#303832] outline-none transition focus:border-[#6C9B7A] focus:ring-2 focus:ring-[#DCEBE0]">
                        @error('quota_gib')
                            <p class="mt-1.5 text-xs text-[#A2382D]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reason" class="mb-1.5 block text-sm font-medium text-[#465047]">Alasan perubahan</label>
                        <textarea id="reason" name="reason" rows="3" maxlength="500" required
                                  class="w-full rounded-xl border border-[#D9E1DA] bg-white px-3.5 py-2.5 text-sm text-[#303832] outline-none transition focus:border-[#6C9B7A] focus:ring-2 focus:ring-[#DCEBE0]"
                                  placeholder="Contoh: penyesuaian kapasitas untuk periode dokumentasi baru">{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="mt-1.5 text-xs text-[#A2382D]">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-xl border border-[#F0D0CC] bg-[#FFF5F3] px-3.5 py-3 text-xs text-[#963C33]">
                            Periksa kembali data pengaturan kapasitas.
                        </div>
                    @endif

                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#1F5C3D] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#194B32] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F4C84A] focus-visible:ring-offset-2">
                        Simpan kapasitas
                    </button>
                </form>
            </div>
        @endcan
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#DCE3DD] bg-white shadow-sm">
        <div class="border-b border-[#E8ECE7] px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#EEF1F7] text-[#53627E]">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5m4-1v5l3 2"/></svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-[#303832]">Riwayat perubahan kapasitas</h2>
                    <p class="mt-0.5 text-xs text-[#7B837B]">Setiap perubahan kuota tercatat di sini.</p>
                </div>
            </div>
            
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E8ECE7] text-sm">
                <thead class="bg-[#F7F8F6] text-left text-xs font-semibold uppercase tracking-wide text-[#758076]">
                    <tr>
                        <th class="px-5 py-3 sm:px-6">Waktu</th>
                        <th class="px-5 py-3">Admin</th>
                        <th class="px-5 py-3">Perubahan</th>
                        <th class="px-5 py-3 sm:px-6">Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF0ED]">
                    @forelse ($history as $entry)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-[#737D74] sm:px-6">{{ $entry->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-medium text-[#465047]">{{ $entry->actor_name }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-[#465047]">
                                <span>{{ number_format($entry->previous_quota_bytes / 1073741824, 2) }} GiB</span>
                                <span class="px-1 text-[#A0A79F]">→</span>
                                <span class="font-semibold">{{ number_format($entry->new_quota_bytes / 1073741824, 2) }} GiB</span>
                            </td>
                            <td class="min-w-[220px] px-5 py-3 text-xs leading-5 text-[#737D74] sm:px-6">{{ $entry->reason }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-[#858D86]">Belum ada perubahan kapasitas penyimpanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($history->hasPages())
            <div class="border-t border-[#E8ECE7] px-5 py-4 sm:px-6">
                {{ $history->links() }}
            </div>
        @endif
    </section>

    <p class="text-xs leading-5 text-[#858D86]">
        Catatan: angka kuota utama berasal dari pencatatan internal aplikasi pada PostgreSQL dan penyimpanan lokal yang saat ini dikonfigurasi. Dashboard ini belum membaca penggunaan Cloudflare R2.
    </p>
</div>
@endsection
