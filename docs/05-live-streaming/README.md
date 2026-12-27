# Live Streaming Galeri Sekolah

**Status:** Blueprint — belum diimplementasikan  
**Dokumen induk:** [Arsitektur](ARCHITECTURE.md), [Keamanan dan Privasi](SECURITY-AND-PRIVACY.md), [Roadmap Implementasi](IMPLEMENTATION-ROADMAP.md)

## Tujuan

Menyediakan siaran langsung kegiatan sekolah—misalnya kemah, study tour, pentas, dan kegiatan lapangan—yang dapat ditonton wali murid melalui satu alamat tetap:

`https://galeri.smkn1krangkeng.my.id/live`

Alamat tersebut tidak berubah antar-kegiatan. Landing page menampilkan thumbnail dan informasi kegiatan yang sedang live. Ketika tidak ada siaran, halaman dapat menampilkan jadwal atau arsip tayangan ulang.

## Prinsip produk

1. Satu siaran aktif pada satu waktu untuk MVP.
2. Satu URL publik tetap: `/live`; isi halaman mengikuti siaran aktif.
3. Wali murid menonton melalui browser HP/desktop, tanpa akun, PIN, atau aplikasi khusus.
4. Penyiar utama dapat memulai siaran langsung dari browser HP; OBS atau aplikasi encoder RTMP/SRT menjadi opsi cadangan.
5. Video tidak melewati request Laravel. Laravel mengelola metadata, jadwal, hak siar, dan status; media server menangani aliran video.
6. Rekaman siaran disimpan terpisah dari kuota upload media Galeri yang sudah ada.
7. Tidak mengubah atau mendesain ulang halaman/fitur galeri yang sudah berjalan. Penambahan UI mengikuti sistem desain yang ada.
8. Tidak mengaktifkan layanan berbayar atau mengubah konfigurasi produksi sebelum ada persetujuan dan rencana deployment.

## Ringkasan rancangan

- **Aplikasi pengelola:** Laravel yang sudah ada.
- **Media server awal yang dievaluasi:** MediaMTX, pada layanan/subdomain streaming terpisah.
- **Sumber siaran utama:** browser HP dengan kamera dan mikrofon melalui WebRTC/WHIP sesuai dukungan versi MediaMTX yang dipilih.
- **Sumber siaran cadangan:** OBS atau aplikasi mobile encoder menggunakan RTMP/SRT.
- **Playback untuk banyak penonton:** HLS melalui endpoint media terpisah; evaluasi CDN video sebelum skala penonton besar.
- **Rekaman:** rekaman server menjadi MP4/format hasil final yang diverifikasi sebelum ditawarkan untuk diputar atau diunduh.

## Keputusan yang belum final

- Kapasitas VPS, bandwidth upload/download, dan jumlah penonton bersamaan belum diketahui.
- Pilihan TURN/STUN, jaringan/port publik, DNS, TLS, dan dukungan Cloudflare Tunnel harus diuji.
- CDN dan biaya distribusi belum dipilih.
- Batas durasi, ukuran, retensi rekaman, serta kapasitas disk arsip perlu disepakati.
- Kebijakan sekolah untuk menampilkan siswa dan membagikan rekaman perlu disetujui.

Jangan menganggap MediaMTX, CDN, browser publisher, atau recording sudah terpasang/aktif. Dokumen ini adalah rancangan, bukan bukti implementasi.
