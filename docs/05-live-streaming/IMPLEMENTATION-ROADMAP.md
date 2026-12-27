# Roadmap Implementasi Live Streaming

**Status seluruh item:** belum diimplementasikan kecuali ditandai sebaliknya. Dokumen ini tidak mengubah roadmap MVP galeri yang sudah selesai.

## Aturan isolasi repository

- Pengembangan kode Live Streaming wajib dilakukan pada branch terpisah: `feature/live-streaming` (atau nama bertanggal yang disepakati).
- Branch fitur dibuat dari `main` setelah dokumen blueprint ini masuk ke `main`.
- Jangan menggabungkan branch Live Streaming ke branch produksi/galeri tanpa review dan persetujuan eksplisit.
- Jangan mengubah modul, tabel, route, UI, upload, storage quota, media processing, atau perilaku galeri yang sudah ada kecuali ada integrasi yang disetujui dan terdokumentasi.
- Semua perubahan live harus berada pada namespace, konfigurasi, service, route, tabel, dan storage terpisah. Hindari migration yang memodifikasi tabel galeri yang ada.
- Dokumentasi blueprint ini boleh berada di `main`; implementasi tetap berada di branch Live Streaming.
- Tidak ada deployment atau perubahan VPS dalam tahap dokumentasi.

## Phase 0 — Blueprint (dokumen saja)

- [x] Definisikan kebutuhan satu URL penonton permanen `/live`.
- [x] Definisikan thumbnail siaran aktif di landing page.
- [x] Definisikan penonton tanpa akun/PIN.
- [x] Definisikan siaran utama langsung dari browser HP.
- [x] Definisikan OBS/encoder RTMP/SRT sebagai fallback.
- [x] Pisahkan media plane dari Laravel.
- [x] Pisahkan recording storage dari kuota upload galeri.
- [x] Catat batasan bandwidth, WebRTC, TURN, CDN, dan privasi.
- [ ] Review blueprint dan setujui batasan kapasitas/retensi.

## Phase 1 — Discovery dan proof of concept

- [ ] Periksa kondisi VPS, kapasitas CPU/RAM/disk, network interface, public IP, bandwidth dan provider egress.
- [ ] Validasi domain/subdomain media, TLS, firewall, dan akses dari jaringan seluler.
- [ ] Pilih versi MediaMTX yang dipin; review konfigurasi dan security advisories.
- [ ] Uji browser mobile publish melalui WebRTC/WHIP dari Android dan iOS yang tersedia.
- [ ] Uji ICE UDP/TCP; tambahkan coturn hanya bila diperlukan.
- [ ] Uji fallback RTMP/SRT dari aplikasi HP dan OBS.
- [ ] Uji HLS playback di Chrome Android, Safari iOS, Edge/Chrome desktop.
- [ ] Uji konektivitas di belakang Cloudflare Tunnel/proxy; jangan menganggap tunnel HTTP mendukung media UDP.
- [ ] Ukur ingress, egress, CPU, RAM, latency, packet loss, dan stabilitas sesi.
- [ ] Putuskan apakah CDN diperlukan berdasarkan kapasitas/biaya aktual.

**Exit:** proof-of-concept stabil dari jaringan eksternal; tidak ada secret atau port admin terekspos.

## Phase 2 — Isolated backend and operations

- [ ] Definisikan tabel/namespace khusus live (events/sessions/recordings) tanpa mengubah tabel galeri.
- [ ] Definisikan service adapter MediaMTX dan private control API.
- [ ] Implementasikan token publish per sesi, publish-only, expiry dan revoke.
- [ ] Implementasikan satu sesi aktif dan state machine.
- [ ] Implementasikan audit log dan rate limit.
- [ ] Buat service systemd/container khusus media server, log, health check, dan monitoring.
- [ ] Buat konfigurasi firewall dan reverse proxy khusus.
- [ ] Buat volume arsip khusus, batas kapasitas, retensi, dan alarm.

**Exit:** backend live terisolasi dan lifecycle sesi dapat diuji tanpa mempengaruhi galeri.

## Phase 3 — Mobile broadcaster

- [ ] Buat halaman operator responsif untuk HP.
- [ ] Preview kamera/mikrofon dan pilihan kamera depan/belakang.
- [ ] Minta izin browser melalui HTTPS.
- [ ] Implementasikan WebRTC/WHIP publisher dan feedback koneksi.
- [ ] Pilihan kualitas 480p/720p; 1080p hanya setelah validasi.
- [ ] Tampilkan status, durasi, indikator jaringan, error, reconnect, dan stop.
- [ ] Berikan panduan menjaga layar aktif, baterai, dan koneksi.
- [ ] Sediakan fallback encoder app/OBS dengan stream key sesi yang aman.

**Exit:** operator dapat memulai/mengakhiri live dari HP yang didukung tanpa OBS.

## Phase 4 — Public viewer and landing page

- [ ] Tambahkan kartu thumbnail live aktif pada landing page dengan gaya UI yang ada.
- [ ] Implementasikan satu route permanen `/live`.
- [ ] Metadata aktif dan player mengikuti sesi aktif secara otomatis.
- [ ] Implementasikan HLS player dan fallback/error/empty states.
- [ ] Tampilkan jadwal mendatang atau arsip saat tidak ada live.
- [ ] Pastikan stream key dan internal endpoint tidak pernah terekspos.
- [ ] Uji akses tanpa login/PIN dari perangkat wali murid.

**Exit:** satu URL tetap berfungsi untuk semua kegiatan dan status siaran.

## Phase 5 — Recording, replay, download

- [ ] Aktifkan recording per sesi.
- [ ] Finalisasi dan validasi rekaman setelah live selesai.
- [ ] Generate thumbnail, durasi, ukuran dan metadata.
- [ ] Tampilkan arsip tayangan ulang.
- [ ] Sediakan download MP4 hanya setelah status ready dan kebijakan publikasi terpenuhi.
- [ ] Terapkan batas ukuran/durasi, retensi, audit, dan monitoring disk.
- [ ] Uji rekaman terputus, disk penuh, restart service, dan pemulihan.

**Exit:** rekaman valid, dapat diputar/diunduh, dan tidak menghabiskan kuota media Galeri.

## Phase 6 — Load, security and release

- [ ] Uji minimal 5, 10, 25, 50 penonton bertahap sesuai kapasitas yang tersedia.
- [ ] Uji bitrate, concurrent viewers, egress, CDN cache behavior, dan biaya.
- [ ] Uji mobile network switching dan koneksi lemah.
- [ ] Uji akses operator, token replay, token expiry/revoke, dan API private.
- [ ] Uji privasi, consent, takedown, dan kebijakan arsip.
- [ ] Siapkan backup konfigurasi dan rekaman sesuai kebutuhan.
- [ ] Lakukan pilot internal dengan konten non-sensitif.
- [ ] Minta persetujuan sekolah sebelum siaran nyata.

**Exit:** kapasitas terukur, biaya diketahui, privasi dan operasi disetujui.

## Release guardrails

- Tidak ada deployment ke produksi hanya karena branch atau dokumentasi sudah dibuat.
- Tidak ada perubahan database galeri atau kuota 8 GiB untuk menampung rekaman.
- Tidak ada layanan berbayar/CDN berbayar tanpa persetujuan.
- Tidak ada penghapusan media/rekaman otomatis tanpa kebijakan retensi yang disetujui.
- Jangan menjanjikan jumlah penonton maksimum sebelum load test.
