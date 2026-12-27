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

    <section class="rounded-2xl border border-[#DCE3DD] bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div>
                <h2 class="text-base font-semibold text-[#303832]">Kapasitas penyimpanan aplikasi</h2>
                <p class="mt-1 text-sm text-[#7B837B]">Ringkasan kuota internal yang digunakan untuk membatasi unggahan media.</p>
            </div>
            @if ($usageState === 'critical')
                <span class="inline-flex w-fit items-center rounded-full bg-[#FCE9E7] px-3 py-1 text-xs font-semibold text-[#A2382D]">Kritis · kapasitas hampir penuh</span>
            @elseif ($usageState === 'warning')
                <span class="inline-flex w-fit items-center rounded-full bg-[#FFF5DD] px-3 py-1 text-xs font-semibold text-[#8A6415]">Peringatan · penggunaan tinggi</span>
            @else
                <span class="inline-flex w-fit items-center rounded-full bg-[#E7F4ED] px-3 py-1 text-xs font-semibold text-[#1F5C3D]">Normal</span>
            @endif
        </div>

        <div class="mt-6">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="text-3xl font-semibold tracking-tight text-[#303832]">{{ $usedLabel }}</p>
                    <p class="mt-1 text-xs text-[#858D86]">Storage terpakai dari {{ $quotaLabel }}</p>
                </div>
                <p class="text-sm font-semibold tabular-nums text-[#47534A]">{{ number_format($usagePercentage, 1) }}%</p>
            </div>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-[#EEF1ED]" role="progressbar" aria-label="Kapasitas storage teralokasi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($usagePercentage) }}">
                <div class="h-full rounded-full {{ $usageState === 'critical' ? 'bg-[#C64D42]' : ($usageState === 'warning' ? 'bg-[#D5A23C]' : 'bg-[#27865B]') }}" style="width: {{ $usagePercentage }}%"></div>
            </div>
            <div class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-[#7D857D]">
                <span>Terpakai: {{ $usedLabel }}</span>
                <span>Direservasi: {{ $reservedLabel }}</span>
                <span>Tersedia: {{ $remainingLabel }}</span>
            </div>
        </div>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl bg-[#F5F7F4] p-4">
                <p class="text-xs text-[#7B837B]">Total kuota</p>
                <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $quotaLabel }}</p>
            </div>
            <div class="rounded-xl bg-[#F5F7F4] p-4">
                <p class="text-xs text-[#7B837B]">Storage terpakai</p>
                <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $usedLabel }}</p>
            </div>
            <div class="rounded-xl bg-[#F5F7F4] p-4">
                <p class="text-xs text-[#7B837B]">Reservasi aktif</p>
                <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $reservedLabel }}</p>
                <p class="mt-1 text-[11px] text-[#858D86]">{{ number_format($activeReservations) }} reservasi</p>
            </div>
            <div class="rounded-xl bg-[#F5F7F4] p-4">
                <p class="text-xs text-[#7B837B]">Sisa kapasitas</p>
                <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $remainingLabel }}</p>
            </div>
        </div>
    </section>


    <section class="rounded-2xl border border-[#DCE3DD] bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div>
                <h2 class="text-base font-semibold text-[#303832]">Monitoring disk VPS</h2>
                <p class="mt-1 text-sm text-[#7B837B]">Pantau kapasitas filesystem fisik tempat media Galeri Sekolah disimpan.</p>
            </div>
            @if (! $serverDisk['available'])
                <span class="inline-flex w-fit items-center rounded-full bg-[#FCE9E7] px-3 py-1 text-xs font-semibold text-[#A2382D]">Tidak tersedia</span>
            @elseif ($serverDisk['state'] === 'critical')
                <span class="inline-flex w-fit items-center rounded-full bg-[#FCE9E7] px-3 py-1 text-xs font-semibold text-[#A2382D]">Kritis · disk VPS hampir penuh</span>
            @elseif ($serverDisk['state'] === 'warning')
                <span class="inline-flex w-fit items-center rounded-full bg-[#FFF5DD] px-3 py-1 text-xs font-semibold text-[#8A6415]">Peringatan · disk VPS hampir penuh</span>
            @else
                <span class="inline-flex w-fit items-center rounded-full bg-[#E7F4ED] px-3 py-1 text-xs font-semibold text-[#1F5C3D]">Normal</span>
            @endif
        </div>

        @if ($serverDisk['available'])
            <div class="mt-6">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="text-3xl font-semibold tracking-tight text-[#303832]">{{ $serverDiskUsedLabel }}</p>
                        <p class="mt-1 text-xs text-[#858D86]">Disk terpakai dari {{ $serverDiskTotalLabel }}</p>
                    </div>
                    <p class="text-sm font-semibold tabular-nums text-[#47534A]">{{ number_format($serverDisk['usage_percentage'], 1) }}%</p>
                </div>
                <div class="mt-3 h-3 overflow-hidden rounded-full bg-[#EEF1ED]" role="progressbar" aria-label="Penggunaan disk fisik VPS" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($serverDisk['usage_percentage']) }}">
                    <div class="h-full rounded-full {{ $serverDisk['state'] === 'critical' ? 'bg-[#C64D42]' : ($serverDisk['state'] === 'warning' ? 'bg-[#D5A23C]' : 'bg-[#27865B]') }}" style="width: {{ $serverDisk['usage_percentage'] }}%"></div>
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-[#F5F7F4] p-4">
                    <p class="text-xs text-[#7B837B]">Total filesystem</p>
                    <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $serverDiskTotalLabel }}</p>
                </div>
                <div class="rounded-xl bg-[#F5F7F4] p-4">
                    <p class="text-xs text-[#7B837B]">Ruang terpakai</p>
                    <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $serverDiskUsedLabel }}</p>
                </div>
                <div class="rounded-xl bg-[#F5F7F4] p-4">
                    <p class="text-xs text-[#7B837B]">Ruang tersedia</p>
                    <p class="mt-1 text-xl font-semibold text-[#303832]">{{ $serverDiskFreeLabel }}</p>
                </div>
            </div>
        @else
            <div role="alert" class="mt-5 rounded-xl border border-[#F0D0CC] bg-[#FFF5F3] px-4 py-3 text-sm text-[#963C33]">
                Kapasitas disk VPS tidak dapat dibaca. Periksa lokasi filesystem media dan hak akses aplikasi.
            </div>
        @endif

        <p class="mt-4 text-xs leading-5 text-[#858D86]">
            Berbeda dari kuota upload internal aplikasi. Angka ini mencakup seluruh file pada filesystem yang sama, termasuk aplikasi, database, backup, dan log. Peringatan dimulai pada {{ number_format($serverDisk['warning_percentage'] ?? 80, 0) }}% dan status kritis pada {{ number_format($serverDisk['critical_percentage'] ?? 90, 0) }}%.
        </p>
    </section>

    <section class="grid gap-4 xl:grid-cols-[1.1fr_.9fr]">
        <div class="rounded-2xl border border-[#DCE3DD] bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-[#303832]">Rincian media</h2>
                <p class="mt-1 text-sm text-[#7B837B]">Ukuran media yang sudah selesai dicatat ke penggunaan kuota.</p>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-[#E5E9E4] p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-[#465047]">Foto</span>
                        <span class="rounded-full bg-[#E7F4ED] px-2.5 py-1 text-xs font-semibold text-[#1F5C3D]">{{ number_format($imageCount) }} file</span>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-[#303832]">{{ $imageBytesLabel }}</p>
                </div>
                <div class="rounded-xl border border-[#E5E9E4] p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-[#465047]">Video</span>
                        <span class="rounded-full bg-[#EEF1F7] px-2.5 py-1 text-xs font-semibold text-[#4D5D7C]">{{ number_format($videoCount) }} file</span>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-[#303832]">{{ $videoBytesLabel }}</p>
                </div>
            </div>

            <dl class="mt-5 divide-y divide-[#EEF0ED]">
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-[#737D74]">Total media tercatat</dt>
                    <dd class="text-sm font-semibold text-[#303832]">{{ number_format($totalMedia) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-[#737D74]">Sedang menunggu / diproses</dt>
                    <dd class="text-sm font-semibold text-[#303832]">{{ number_format($processingCount) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-[#737D74]">Gagal diproses</dt>
                    <dd class="text-sm font-semibold {{ $failedCount > 0 ? 'text-[#A2382D]' : 'text-[#303832]' }}">{{ number_format($failedCount) }}</dd>
                </div>
            </dl>
        </div>

        @can('storage.quota.manage')
            <div class="rounded-2xl border border-[#DCE3DD] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-[#303832]">Atur kapasitas</h2>
                <p class="mt-1 text-sm text-[#7B837B]">Ubah batas internal penyimpanan aplikasi. Pengaturan ini tidak mengubah paket atau kapasitas Cloudflare.</p>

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
            <h2 class="text-base font-semibold text-[#303832]">Riwayat perubahan kapasitas</h2>
            <p class="mt-1 text-sm text-[#7B837B]">Catatan perubahan kuota yang dilakukan Admin.</p>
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
