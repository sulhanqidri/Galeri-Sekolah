# Keamanan dan Privasi Live Streaming

## 1. Akses dan kewenangan

- Hanya Admin dan Guru yang telah diberi permission siaran yang boleh membuat, menjadwalkan, memulai, mengakhiri, dan mengelola rekaman.
- Pengunjung/wali murid tidak perlu login atau PIN untuk membuka URL penonton tetap `/live`.
- Halaman publik hanya mengembalikan metadata dan stream yang secara eksplisit berstatus publik/aktif.
- Jangan pernah mengembalikan stream key, token publish, credential MediaMTX, alamat API internal, atau konfigurasi server kepada penonton.
- Gunakan token publisher per sesi dengan hak publish saja, path terbatas, dan masa berlaku terbatas. Cabut token setelah sesi berakhir.
- Control API MediaMTX hanya dapat diakses server-side melalui jaringan private; jangan expose ke internet.
- Catat aktor, waktu, perubahan status, mulai/akhir, dan tindakan terhadap rekaman dalam audit log.

## 2. Sifat tautan publik

URL `/live` adalah alamat publik permanen dan tidak berfungsi sebagai rahasia. Siapa pun yang mengetahui alamat tersebut dapat menonton ketika siaran publik aktif. Jangan menaruh informasi pribadi siswa, nomor kontak, data kesehatan, atau detail perjalanan yang sensitif pada judul/deskripsi/overlay.

Karena tidak menggunakan akun/PIN, sistem tidak dapat membatasi penonton hanya kepada wali murid. Sekolah harus memahami bahwa tautan dapat diteruskan dan siaran dapat direkam oleh penonton. Jika di kemudian hari sekolah menghendaki pembatasan keluarga tertentu, itu perubahan kebutuhan dan memerlukan mekanisme autentikasi/tautan bertanda tangan; bukan bagian dari keputusan saat ini.

## 3. Perlindungan siswa

- Sekolah harus menetapkan persetujuan yang sah untuk menyiarkan wajah/suara siswa, khususnya siswa di bawah umur.
- Sediakan zona/kamera yang menghindari siswa yang tidak mendapat izin, serta prosedur menghentikan/menutup kamera ketika diperlukan.
- Hindari menyiarkan papan nama, kartu identitas, daftar peserta, dokumen, layar komputer, lokasi real-time sensitif, atau percakapan pribadi.
- Tentukan penanggung jawab siaran di lokasi dan prosedur darurat/takedown.
- Jangan gunakan face recognition atau identifikasi otomatis siswa.
- Tetapkan kebijakan retensi dan siapa yang boleh mengunduh/menghapus rekaman.

## 4. Transport dan secret management

- Semua halaman operator/penonton menggunakan HTTPS.
- MediaMTX signaling dan playback menggunakan TLS melalui endpoint yang sesuai.
- WebRTC media dienkripsi pada koneksi peer; konfigurasi ICE/TURN tetap perlu pengamanan.
- Simpan secret pada environment/secret manager di server, bukan Git.
- Jangan menulis token atau stream key pada log, analytics, screenshot, URL publik, atau pesan error.
- Batasi ukuran, durasi, dan jumlah sesi siaran.
- Terapkan rate limit pada endpoint Laravel untuk membuat sesi/token dan mengubah status.

## 5. Rekaman dan unduhan

- Rekaman tidak otomatis menjadi arsip publik hanya karena live selesai.
- Status rekaman: recording, processing, ready, failed, expired/deleted sesuai kebijakan.
- Verifikasi container, codec, durasi, ukuran, dan integritas file sebelum menyediakan download.
- Gunakan endpoint unduhan Laravel yang mengotorisasi status publikasi dan merekam audit; file dapat disajikan dari private origin/object storage melalui URL singkat jika kelak dibutuhkan.
- Terapkan batas retensi dan kapasitas arsip yang disetujui sekolah. Jangan berbagi rekaman yang memuat siswa tanpa izin publikasi yang sesuai.

## 6. Ancaman dan mitigasi

| Ancaman | Mitigasi |
|---|---|
| Stream key bocor | Token per sesi, publish-only, expiry/revoke, redaksi log |
| Orang tak berwenang memulai live | Laravel authorization dan token publisher |
| API MediaMTX terekspos | Bind private interface/firewall |
| Penonton mengunduh/menyebarkan siaran | Anggap siaran publik dapat direkam; kebijakan sekolah dan consent |
| Penyalahgunaan endpoint token | Rate limit, audit log, session expiry |
| Disk penuh akibat rekaman | Quota arsip, alarm, durasi maksimum, retention |
| Serangan/traffic berlebih | Rate limit, firewall, CDN/WAF bila sesuai, monitoring |
| Siaran salah/insiden privasi | Tombol stop, takedown procedure, operator pendamping |

## 7. Go-live gate

Tidak boleh siaran nyata dengan siswa sebelum:
- persetujuan/kebijakan sekolah ditetapkan;
- akses operator dan token publish diuji;
- stream key tidak dapat dibaca publik;
- prosedur stop/takedown tersedia;
- kebijakan rekaman, download, dan retensi disetujui;
- uji jaringan seluler eksternal dan uji kapasitas selesai.
