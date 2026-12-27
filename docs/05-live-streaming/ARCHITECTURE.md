# Arsitektur Live Streaming

## 1. Konteks dan batasan

Live Streaming merupakan subsistem terpisah dari galeri dan pipeline upload media. Laravel tetap menjadi control plane. Media server menjadi media plane. Stream key, credential, dan endpoint ingest tidak pernah dikirim ke halaman penonton.

Target pengalaman:
- Sekolah membagikan satu URL permanen `/live`.
- Landing page menampilkan kartu/thumbnail siaran aktif.
- Wali murid membuka URL tersebut dan menonton tanpa login atau PIN.
- Satu siaran aktif untuk MVP; siaran baru menggantikan siaran aktif sebelumnya setelah siaran sebelumnya ditutup.
- Setelah selesai, rekaman tersedia sebagai tayangan ulang/unduhan setelah verifikasi.

## 2. Komponen

### Laravel (control plane)
- Autentikasi operator dan pemeriksaan permission.
- Membuat/mengelola kegiatan dan jadwal siaran.
- Menetapkan satu siaran aktif, status, judul, deskripsi, thumbnail, waktu mulai/selesai.
- Membuat kredensial publish berumur pendek atau stream path/token khusus untuk satu sesi.
- Mengelola lifecycle rekaman dan izin publikasi/unduh.
- Menampilkan status siaran dan informasi operasional.
- Menyimpan metadata saja; jangan menyimpan aliran video dalam request PHP.

### MediaMTX (media plane)
- Menerima siaran browser melalui WebRTC/WHIP bila versi terpilih mendukung alur publisher browser yang dibutuhkan.
- Menyediakan jalur fallback RTMP/SRT untuk OBS atau aplikasi encoder HP.
- Mengubah protokol masuk ke protokol baca yang dibutuhkan tanpa mewajibkan encoder yang sama.
- Menyediakan HLS untuk playback penonton.
- Merekam stream ke direktori arsip khusus.
- API/control plane MediaMTX harus private; Laravel berkomunikasi melalui jaringan internal dan kredensial server-side.

MediaMTX mendukung publikasi dan pembacaan lintas protokol, WebRTC, RTMP, SRT, HLS, recording, playback, dan autentikasi. Lihat [dokumentasi publish/read](https://mediamtx.org/docs/features/publish-and-read) dan [pengantar MediaMTX](https://mediamtx.org/docs/kickoff/introduction).

### Browser penyiar
- Halaman operator meminta izin kamera dan mikrofon melalui secure context HTTPS.
- Pengguna dapat memilih kamera depan/belakang, preview, kualitas, dan mulai/akhiri siaran.
- Browser mengirim stream melalui WebRTC/WHIP; jangan mengirim stream melalui endpoint Laravel.
- Tampilkan indikator jaringan, status koneksi, durasi, dan error yang bisa dipahami.
- Uji perilaku ketika layar terkunci, browser berpindah tab, panggilan masuk, baterai rendah, dan jaringan berganti.
- Browser mobile tidak dijamin dapat terus menyiarkan saat tab berada di background atau layar terkunci. Instruksikan layar tetap aktif dan siapkan encoder app cadangan.

### Penonton
- Halaman tetap `/live` mengambil metadata siaran aktif dari Laravel.
- Player mengambil HLS dari host media/CDN, bukan melalui PHP.
- Jika live tidak aktif, tampilkan jadwal atau arsip tayangan ulang.
- HLS dipilih sebagai baseline untuk distribusi penonton yang lebih banyak; latency lebih tinggi dari WebRTC adalah trade-off yang diterima untuk MVP.

### Recording dan arsip
- Recording dilakukan oleh media server, bukan browser penyiar.
- Simpan rekaman pada volume/disk arsip khusus, terpisah dari `storage/app/private` dan kuota upload Galeri.
- Tandai rekaman belum siap sampai file final ditutup, ukuran stabil, dan probe/validasi FFmpeg berhasil.
- Buat poster/thumbnail dan metadata durasi/ukuran.
- MP4 tersedia untuk playback/download setelah verifikasi dan kebijakan publikasi.
- Retensi dan batas kapasitas wajib diterapkan; jangan hapus rekaman secara otomatis tanpa kebijakan dan audit.

## 3. Diagram alur

```mermaid
flowchart TD
    OP[Admin / Guru berwenang] --> LAR[Laravel: jadwal, token, status]
    PHONE[Browser HP: kamera + mikrofon] -->|WebRTC / WHIP| MTX[MediaMTX]
    OBS[OBS / aplikasi encoder cadangan] -->|RTMP / SRT| MTX
    LAR -->|private API / auth| MTX
    MTX -->|HLS| CDN[Video CDN opsional]
    MTX -->|HLS jika tanpa CDN| WEB[Halaman /live]
    CDN --> WEB
    PARENT[Wali murid] --> WEB
    MTX -->|record| ARCHIVE[Arsip rekaman terpisah]
    ARCHIVE -->|verifikasi| REPLAY[Playback / download]
    LAR --> WEB
```

## 4. Network dan ingress

- Pisahkan hostname aplikasi dan hostname media, misalnya `stream.galeri.smkn1krangkeng.my.id`; nama ini contoh dan belum dikonfigurasi.
- Jangan menganggap Cloudflare Tunnel/HTTP proxy biasa otomatis meneruskan media WebRTC UDP/ICE. Jalur media harus diuji dari jaringan seluler dan Wi-Fi eksternal.
- WebRTC umumnya memerlukan signaling HTTPS dan jalur ICE UDP; siapkan TCP fallback dan/atau TURN (misalnya coturn) hanya jika uji konektivitas membuktikan diperlukan.
- RTMP/SRT fallback memerlukan port yang sesuai dan firewall terbatas; jangan membuka API admin MediaMTX ke publik.
- HLS dapat melalui HTTPS reverse proxy/CDN. Manifest live bersifat dinamis dan aturan cache harus tepat; jangan cache playlist/manifest lama. Cache segmen hanya setelah pengujian konsistensi, token akses, dan purge/TTL.
- Dokumentasikan port, DNS, TLS, firewall, trusted proxy, dan jalur IP publik sebelum deployment.

MediaMTX menjelaskan port/protokol dan pilihan WebRTC/ICE di [publish/read](https://mediamtx.org/docs/features/publish-and-read), [konfigurasi](https://mediamtx.org/docs/references/configuration-file), dan [fitur WebRTC](https://mediamtx.org/docs/features/webrtc-specific-features).

## 5. Bandwidth dan skala

- Uplink lokasi kegiatan: satu aliran encoder ke media server. Koneksi seluler/lokasi harus mampu upload stabil di atas bitrate target dengan headroom.
- VPS origin: menerima satu ingress dan mengirimkan egress kepada penonton jika tanpa CDN. Egress bertambah sebanding dengan jumlah penonton dan bitrate.
- Penonton: setiap perangkat memakai kuota internetnya sendiri untuk menerima video.
- CDN dapat mengurangi egress origin dengan cache segmen HLS yang sama; CDN bukan bandwidth gratis dan biaya/kuota provider harus dihitung.
- WebRTC playback langsung ke setiap penonton bukan baseline untuk jumlah penonton besar karena koneksi per penonton membebani origin.
- Sebelum produksi, ukur kapasitas jaringan VPS, bandwidth provider, CPU/RAM, packet loss, dan jumlah penonton serentak. Jumlah penonton maksimum belum ditetapkan.

## 6. Profil kualitas adaptif

Default uji awal: 720p, 25/30 fps dengan bitrate konservatif yang dapat diubah setelah pengukuran. Sediakan pilihan 480p untuk perangkat/jaringan terbatas. 1080p bukan default dan hanya diaktifkan setelah tes perangkat, upload, CPU encoder, dan egress.

Kualitas sumber dibatasi kemampuan HP dan jaringan operator. Server tidak dapat membuat kamera/encoder HP yang lemah menjadi sumber 1080p yang stabil. Adaptive bitrate/transcoding multi-rendition merupakan tahap lanjutan dan menambah kebutuhan CPU/storage/bandwidth.

## 7. Keputusan desain

- Satu stream aktif untuk MVP.
- URL penonton tetap `/live`, tanpa PIN/login sesuai kebutuhan produk saat ini.
- Siaran hanya bisa dimulai oleh akun operator yang berwenang.
- Stream key/token publisher tidak sama dengan URL penonton dan tidak pernah ditampilkan pada halaman publik.
- Thumbnail aktif berasal dari poster yang diunggah/dihasilkan, bukan otomatis mengambil frame publik tanpa kebijakan.
- Tidak ada chat/live comments pada MVP.
- Integrasi CDN diputuskan setelah uji beban dan analisis biaya.
