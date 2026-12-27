# Galeri Sekolah

Aplikasi arsip dan galeri dokumentasi digital untuk **SMKN 1 Krangkeng**. Guru dan siswa dapat berkontribusi mengunggah foto/video ke kegiatan yang tersedia. Dokumentasi melewati validasi, pemrosesan media, dan persetujuan sebelum dipublikasikan.

## Tujuan

- Mengumpulkan dokumentasi kegiatan sekolah dari tim dokumentasi, guru, dan siswa.
- Menata file berdasarkan tahun, kegiatan, dan album.
- Menyediakan galeri publik maupun internal sesuai izin.
- Menjaga file master dan metadata dokumentasi secara terpisah.
- Mengendalikan pemakaian storage dan biaya layanan eksternal.

## Stack yang disepakati

| Area | Teknologi |
|---|---|
| Backend | Laravel (PHP) |
| Database | PostgreSQL |
| Web server | Nginx |
| Akses server | Cloudflare Tunnel |
| Object storage | Cloudflare R2 Standard |
| Optimasi foto | libvips |
| Konversi video | FFmpeg |
| Background processing | Laravel Queue |
| Frontend awal | Blade + Tailwind CSS |

Rust tidak digunakan pada tahap awal. Pemrosesan gambar/video dikerjakan oleh libvips dan FFmpeg, bukan oleh request PHP.

## Prinsip arsitektur

1. Server Debian 13 (target: 8 vCPU, RAM 16 GB, virtual disk 50 GB) mengelola aplikasi, database, metadata, autentikasi, dan antrean.
2. File media tidak disimpan permanen di disk VPS atau di kolom database.
3. Upload browser dilakukan langsung ke R2 menggunakan URL sementara yang dibuat backend.
4. File upload baru masuk ke area karantina dan tidak otomatis tampil di galeri.
5. File master dipertahankan sebagai arsip privat; versi teroptimasi digunakan untuk tampilan galeri.
6. Guru dan siswa memiliki hak kontribusi terbatas. Publikasi memerlukan persetujuan editor.
7. Sistem menerapkan kuota, batas ukuran, validasi isi file, audit log, dan pemantauan storage.
8. R2 free tier menjadi target biaya, bukan jaminan biaya selalu nol. Penggunaan di atas kuota gratis dapat menimbulkan biaya; sistem harus membatasi upload sebelum batas tercapai.

## Status proyek

**Tahap: dokumentasi fondasi / blueprint.** Server masih dalam proses instalasi. Belum ada deployment, bucket R2, kredensial, atau aplikasi produksi yang dibuat.

## Dokumentasi

- [Project Charter](docs/00-governance/PROJECT-CHARTER.md)
- [System Architecture](docs/01-architecture/SYSTEM-ARCHITECTURE.md)
- [Security and Privacy](docs/02-security/SECURITY-AND-PRIVACY.md)
- [Roadmap](docs/00-governance/ROADMAP.md)
- [Debian 13 Server Baseline](docs/03-server/DEBIAN-13-BASELINE.md)
- [Server Installation Plan](docs/03-server/INSTALLATION-PLAN.md)
- [Production Readiness Checklist](docs/03-server/PRODUCTION-READINESS-CHECKLIST.md)
- [Read-only Server Preflight Script](scripts/server-preflight.sh)
- [Debian 13 Runtime Installer](scripts/install-runtime-packages.sh)
- [PostgreSQL Database Setup](scripts/create-application-database.sh)
- [PostgreSQL Database Guide](docs/03-server/POSTGRESQL-APPLICATION-DATABASE.md)
- [PostgreSQL Database Verifier](scripts/verify-application-database.sh)
- [Nginx Loopback Installer](scripts/install-nginx-loopback.sh)
- [Nginx Loopback Repair](scripts/repair-nginx-loopback.sh)
- [Laravel 13 Bootstrap](scripts/bootstrap-laravel-project.sh)
- [Laravel Bootstrap Guide](docs/04-application/LARAVEL-BOOTSTRAP.md)
- [Nginx Loopback Guide](docs/03-server/NGINX-LOOPBACK-ORIGIN.md)
- [ADR-0001: Application Stack](docs/09-decisions/ADR-0001-APPLICATION-STACK.md)
- [ADR-0002: Storage Strategy](docs/09-decisions/ADR-0002-STORAGE-STRATEGY.md)
- [ADR-0003: Media Processing](docs/09-decisions/ADR-0003-MEDIA-PROCESSING.md)

## Development rules

- Semua perubahan arsitektur penting dicatat sebagai ADR.
- Jangan commit `.env`, API token, R2 secret, private key, database password, atau data siswa.
- Jangan menggunakan foto/video siswa asli sebagai fixture atau contoh di repository publik.
- Perubahan database harus disertai migration dan pengujian.
- Fitur publikasi harus diuji untuk memastikan media privat tidak dapat diakses tanpa izin.
- Jangan menerapkan perubahan server produksi tanpa pemeriksaan dan persetujuan terlebih dahulu.

## Repository

Repository ini bersifat **public**. Hanya source code dan dokumentasi teknis non-rahasia yang boleh disimpan di sini. Media, data pengguna, konfigurasi privat, dan kredensial tidak boleh dimasukkan ke Git.

## Live Streaming (blueprint)

- [Dokumentasi Live Streaming](docs/05-live-streaming/README.md)
- [Arsitektur Live Streaming](docs/05-live-streaming/ARCHITECTURE.md)
- [Keamanan dan Privasi Live Streaming](docs/05-live-streaming/SECURITY-AND-PRIVACY.md)
- [Roadmap Implementasi Live Streaming](docs/05-live-streaming/IMPLEMENTATION-ROADMAP.md)
