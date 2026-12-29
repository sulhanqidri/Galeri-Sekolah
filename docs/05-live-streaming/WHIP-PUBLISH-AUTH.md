# Perlindungan endpoint WHIP dengan token operator

Halaman /live/operator dan endpoint penerbitan token dilindungi oleh Laravel. Endpoint WHIP MediaMTX berada di belakang reverse proxy, sehingga route Laravel saja tidak cukup untuk mengotorisasi permintaan publish.

## Alur

1. Operator aktif dengan permission live.manage membuka panel operator.
2. Browser meminta token melalui POST /live/publish-token menggunakan sesi Laravel dan CSRF.
3. Laravel mengeluarkan token terenkripsi berumur pendek (default 120 detik).
4. Browser mengirim token sebagai header Authorization: Bearer pada permintaan WHIP awal.
5. Nginx auth_request meneruskan pemeriksaan ke GET /live/authorize-publish.
6. Laravel mendekripsi token dan memeriksa expiry, status akun, dan permission terkini.
7. Jika valid, Nginx meneruskan WHIP offer ke MediaMTX. Header bearer dihapus sebelum permintaan diteruskan ke MediaMTX.
8. Permintaan DELETE untuk menutup resource WHIP diteruskan melalui location media umum; token tidak perlu bertahan sepanjang siaran.

Token tidak dikirim ke halaman penonton atau dimasukkan ke URL/query string.

## Konfigurasi Nginx pada clone

Sesuaikan file site Nginx yang melayani domain Galeri Sekolah pada VM clone. Pertahankan proxy header, timeout, dan proxy_redirect yang sudah berfungsi. Tambahkan location exact berikut sebelum location umum /__stream/webrtc/:

    location = /__stream/webrtc/live/whip {
        auth_request /live/authorize-publish;
        proxy_pass http://127.0.0.1:8889/live/whip;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Authorization "";
        proxy_buffering off;
        proxy_request_buffering off;
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
        proxy_redirect / https://live.djohari.my.id/__stream/webrtc/;
    }

Ganti hostname pada proxy_redirect dengan hostname HTTPS yang benar jika berbeda. Location umum /__stream/webrtc/ tetap diperlukan untuk resource WHIP setelah sesi dibuat (termasuk PATCH/DELETE), serta endpoint WebRTC lain yang memang digunakan.

auth_request membuat subrequest internal ke route Laravel /live/authorize-publish. Subrequest Nginx mewarisi header input dari request asal. Pastikan blok PHP/FastCGI pada site juga meneruskan header Authorization ke PHP dengan parameter berikut (jika belum ada):

    fastcgi_param HTTP_AUTHORIZATION $http_authorization;

Browser mengirim header bearer pada WHIP POST; Laravel membacanya melalui Request::bearerToken(). Header tersebut sengaja dikosongkan saat proxying request ke MediaMTX. Setelah reload, verifikasi route authorizer dengan token yang benar dan token yang salah sebelum mencoba siaran.

Jika konfigurasi menggunakan location lain yang lebih spesifik atau ada lapisan reverse proxy tambahan, pastikan permintaan ke /__stream/webrtc/live/whip melewati location yang dilindungi. Jangan membuat location ^~ /__stream/webrtc/ di server/lapisan yang lebih luar tanpa meneruskan perlindungan ini ke origin.

## Penerapan aman

Pada VM clone saja:

1. Backup file site Nginx.
2. Tambahkan location exact di atas.
3. Jalankan nginx -t.
4. Jika valid, reload Nginx.
5. Uji sebagai operator berizin: tombol Mulai Siaran harus berhasil.
6. Uji tanpa header bearer: POST /__stream/webrtc/live/whip harus menghasilkan 401 dari auth subrequest dan tidak mencapai MediaMTX.
7. Uji akun tanpa permission live.manage: tidak dapat meminta token.
8. Uji halaman penonton /live tanpa login: tetap dapat menonton HLS.

Jangan membuka port HTTP API MediaMTX ke publik. Jangan menambahkan token ke access log atau query string.

## Batasan

- Token terenkripsi memakai Laravel APP_KEY; semua worker Laravel yang melayani aplikasi harus menggunakan key yang sama.
- Token default hanya berlaku 120 detik. Nginx hanya melakukan pemeriksaan pada WHIP POST awal, bukan pada resource DELETE selama sesi.
- Perubahan konfigurasi Nginx belum diterapkan otomatis oleh commit ini. Terapkan dan validasi secara manual pada VM clone sebelum mengaktifkan publisher native.
- MediaMTX harus tetap hanya dapat dijangkau melalui reverse proxy untuk signaling. Port ICE UDP adalah jalur media dan harus mengikuti firewall serta konfigurasi WebRTC yang sudah diuji.
