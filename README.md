# Ruang Baca — Perpustakaan Digital &amp; Audiobook Berbasis Bab

Platform baca-dengar per bab. Satu buku bisa dinikmati sebagai teks atau audiobook,
progres tersimpan per akun dan bisa dilanjutkan dari perangkat mana pun.

`APP_NAME` sengaja berupa placeholder di konfigurasi (`backend/.env` → `APP_NAME`),
sehingga nama produk mudah diganti tanpa menyentuh kode.

## Isi repositori

```
.
├── backend/                 Laravel 13 · REST API /api/v1 + panel admin Inertia
│   ├── app/Modules/         modular monolith
│   │   ├── Admin/           controller panel admin (Inertia)
│   │   ├── Audio/           upload, job pemrosesan, stream privat + Range
│   │   ├── Catalog/         buku, bab, genre, penulis, pencarian, beranda
│   │   ├── Commerce/        entitlement/subscription/transaction (kerangka)
│   │   ├── Engagement/      review, komentar (kerangka, UI nonaktif)
│   │   ├── Identity/        auth, profil, role, permission, policy
│   │   ├── Library/         perpustakaan pribadi + bookmark
│   │   ├── Progress/        progress baca/dengar + aturan sinkronisasi
│   │   └── System/          audit log, event analitik, settings
│   ├── app/Enums/           status konten/audio, mode, role
│   ├── database/            migration, model factory, seeder demo
│   ├── resources/js/Pages/Admin/  halaman Inertia (Vue 3 + TS)
│   ├── routes/api.php       kontrak API v1
│   └── tests/Feature/       Pest: auth, katalog, progress, audio, admin
├── frontend/                Vue 3 + TypeScript + Tailwind + Pinia (PWA)
│   ├── src/views/           Beranda, Jelajah, Detail, Reader, Perpustakaan, Profil
│   ├── src/components/      kartu buku, mini player, player penuh, state
│   ├── src/stores/          auth, reader (preferensi), player (persisten)
│   └── src/lib/             API client, tipe, format, encoding posisi baca
├── docker/                  Dockerfile php-fpm/nginx/web, entrypoint
├── docs/openapi.yaml        OpenAPI 3.1 untuk seluruh endpoint
├── docker-compose.yml       php-fpm, nginx(api), nginx(web), mysql, redis, queue, scheduler, minio
└── .github/workflows/ci.yml Pint + Pest, typecheck + Vitest + build
```

## Menjalankan dengan Docker (MySQL 8.4 + Redis + MinIO)

```bash
cp backend/.env.example backend/.env
# isi APP_KEY
docker compose run --rm app php artisan key:generate
docker compose up -d --build
```

- Web/PWA: <http://localhost:3000>
- API: <http://localhost:8000/api/v1>
- Panel admin: <http://localhost:8000/admin>
- MinIO console: <http://localhost:9001> (minioadmin / minioadmin)

Image S3 memakai `pgsty/silo`, fork MinIO yang masih dirawat, karena MinIO
menghapus image `minio/minio` dan `minio/mc` dari Docker Hub. Perintah, variabel,
dan port tetap sama.

Container `app` menjalankan `migrate` dan (dengan `SEED_DATABASE=true`) seeder demo
saat start. Queue worker dan scheduler berjalan sebagai service terpisah.

## Menjalankan tanpa Docker (SQLite/MySQL lokal)

```bash
cd backend
composer install
cp .env.example .env             # set DB_CONNECTION=sqlite untuk cepat
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm install && npm run build     # aset panel admin
php artisan serve --port=8000

cd ../frontend
npm install
npm run dev                      # http://localhost:3000, proxy /api → :8000
```

## Akun contoh (hasil seeder)

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Super Admin | admin@perpustakaan.test | password |
| Admin Konten | konten@perpustakaan.test | password |
| Editor | editor@perpustakaan.test | password |
| Moderator | moderator@perpustakaan.test | password |
| Analyst | analyst@perpustakaan.test | password |
| Pembaca | pembaca@perpustakaan.test | password |

Data demo: 3 penulis, 10 buku terbit, 53 bab dengan teks orisinal, 22 bab ber-audio
(file WAV pendek yang benar-benar bisa diputar).

## Perintah penting

```bash
# Backend
php artisan test                 # Pest
./vendor/bin/pint                # lint/format
php artisan content:publish-scheduled   # juga dijalankan scheduler tiap menit
php artisan queue:work           # worker audio (docker: service queue)

# Frontend
npm run typecheck
npm run test                     # Vitest
npm run build
```

## Keputusan arsitektur

1. **Modular monolith**: setiap domain punya folder sendiri (`app/Modules/<Domain>`)
   berisi model, controller, request, resource, service, policy. Tidak ada akses
   lintas modul selain lewat service (mis. `EntitlementService`, `AudioStorage`).
2. **Envelope API konsisten** (`data`, `meta`, `message`, `code`) lewat
   `App\Support\ApiResponse`; error validasi/auth/404/429 juga memakai bentuk sama.
3. **Token bearer (Sanctum)** untuk semua klien. Dengan begitu web, PWA, dan Android
   memakai kontrak yang sama; sesi web admin memakai session + CSRF.
4. **Posisi baca stabil**: `user_progress.position_value = paragraf * 100000 + offset`.
   Bukan piksel scroll, sehingga tetap valid saat ukuran font/lebar layar berubah.
   Di frontend, encode/decode ada di `frontend/src/lib/progress.ts`.
5. **Progress baca dan dengar terpisah** (`UNIQUE(user_id, book_id, mode)`), sehingga
   menyimak audio tidak pernah menimpa posisi baca. Konflik sinkronisasi memakai
   `client_updated_at` terbaru; versi lama dijawab `meta.applied = false`.
6. **Audio privat**: file hanya di object storage privat (`books/{book}/chapters/{chapter}/audio-main.*`),
   API mengembalikan URL relatif berumur 10 menit dengan tanda tangan HMAC (id audio +
   kedaluwarsa) ke endpoint sendiri. Tanda tangan tidak terikat host, sehingga tetap
   valid di belakang proxy/CDN; endpoint memeriksa akses ulang, melayani HTTP Range,
   lalu (di S3) mengalihkan ke presigned URL privat.
7. **Sanitasi HTML di model** (`setContentHtmlAttribute` → HTMLPurifier allowlist),
   jadi HTML tersimpan selalu aman untuk `v-html`, siapa pun penulisnya.
8. **Policy berbasis permission** (bukan sekadar menyembunyikan menu): `books.publish`,
   `audio.manage`, dan seterusnya diperiksa di backend. Super Admin tidak bisa
   dikurangi permission-nya agar tidak terkunci.
9. **Konten arsip memakai soft delete + status**, sehingga buku yang pernah terbit
   tidak hilang permanen.
10. **Cache katalog di Redis** (`catalog:home`, `catalog:genres`) dan eager loading
    (`with('chapters.audio')`) untuk menghindari N+1 pada daftar buku.

## Keamanan &amp; privasi

- Password hash bawaan Laravel; login dibatasi 5 percobaan/menit per email+IP,
  registrasi/reset 10/menit, pencarian 30/menit, progress 120/menit.
- Validasi file audio di server: ekstensi, MIME asli (finfo), isi file harus terbaca
  sebagai audio (getID3), ukuran maksimum dari konfigurasi, checksum SHA-256 disimpan.
- HTML bab disanitasi; CSRF aktif untuk sesi web; token untuk klien native.
- Analytics hanya menyimpan nama event whitelist + metadata skalar; tidak ada isi bab
  atau teks catatan pengguna.
- Hapus akun: token dicabut, progres/bookmark/perpustakaan dihapus, data akun
  dianonimkan. `.env` dan secret ada di `.gitignore`.

## Pengujian

Backend (Pest, 50 test / 223 assertion):

- `AuthTest` — registrasi, validasi, login, rate limit, logout, verifikasi email,
  reset password, preferensi, hapus akun.
- `CatalogTest` — hanya buku terbit yang tampil, filter genre/pencarian, detail tanpa
  isi bab, bab draf tersembunyi, bab terkunci saat enforcement aktif, genre, search, home.
- `ProgressLibraryTest` — progres baca vs dengar tidak saling menimpa, validasi bab
  milik buku, konflik timestamp, posisi paragraf+offset, perpustakaan, bookmark.
- `AudioTest` — signed URL, 409 saat audio belum siap, tanda tangan kedaluwarsa/dirusak,
  HTTP Range 206, header cache `immutable` + ETag + `304 Not Modified`, validasi upload
  (PDF &amp; ukuran), pemrosesan metadata jadi `ready`.
- `AdminTest` — login admin, blokir non-admin, CRUD buku, sanitasi bab, editor tidak
  boleh menerbitkan, publikasi menunggu bab terbit, penjadwalan, reorder bab,
  permission Super Admin terkunci, audit log.

Frontend (Vitest, 9 test): encoding posisi baca &amp; perhitungan persen, render kartu buku.

## Kapasitas streaming audio

Uji beban ada di `backend/tests/load/audio-stream-loadtest.mjs` (Node, tanpa dependensi).
Skrip menandatangani URL sendiri, lalu mengukur tiga hal: `304` revalidasi, permintaan
range berurutan, dan unduhan penuh paralel.

```bash
cd backend
node tests/load/audio-stream-loadtest.mjs --base=http://127.0.0.1:8000 --audio=23,1 \
  --concurrency=8 --duration=15
```

Hasil pada mesin uji (2 vCPU, PHP 8.4 tanpa OPcache, PHP built-in server, koneksi
loopback, file uji 9,9 MB dan 353 kB, tanpa batas rate limit):

| Skenario | Permintaan/detik | p50 | p95 | Total byte/detik |
| --- | --- | --- | --- | --- |
| 1 worker, range 64 kB berurutan | 5,1 | 193 ms | 232 ms | 0,6 MB/detik |
| 1 worker, 8 unduhan penuh paralel | 4,9 unduhan/detik | 1,60 s | 1,80 s | 25,4 MB/detik |
| 4 worker, beban sama | 4,5 | 222 ms | 297 ms | 21,9 MB/detik |

Empat worker tidak menambah throughput di mesin ini karena hanya ada 2 vCPU dan setiap
permintaan membayar bootstrap Laravel tanpa OPcache (~190 ms per permintaan).

Jawaban untuk "berapa pendengar per worker", dengan bitrate 128 kbps (16 kB/detik):

- **Batas bandwidth:** satu worker mengalirkan ~25 MB/detik, jadi sekitar **1.500
  pendengar bersamaan** yang benar-benar mengalir. Batas nyata adalah jaringan keluar
  server, bukan PHP.
- **Batas CPU per permintaan:** satu worker menyelesaikan ~5 permintaan range/detik di
  mesin ini (dengan OPcache di produksi harapkan 3–10× lebih tinggi). Satu bab 9,9 MB
  memakai ~0,5 detik waktu worker (termasuk bootstrap), jadi satu worker memulai ~2
  unduhan bab per detik.
- **Kasus terburuk:** bila klien membaca tepat secepat pemutaran, koneksi ditahan dan
  satu worker melayani satu pendengar. Karena itu audio produksi sebaiknya tidak
  melewati PHP: pakai nginx `X-Accel-Redirect` atau redirect S3 yang sudah ada
  (`AUDIO_DISK=s3`), sehingga worker hanya memeriksa tanda tangan.

Header cache yang dipasang pada respons audio:

- `Cache-Control: private, max-age=<sisa umur URL>, immutable` — `max-age` tidak pernah
  melebihi masa berlaku URL bertanda tangan (default 10 menit).
- `ETag` dari checksum SHA-256 file dan `Last-Modified`; permintaan ulang menjawab
  `304 Not Modified` tanpa byte audio. Permintaan `Range` tetap menjawab `206`.
- Redirect S3 membawa `ResponseCacheControl` yang sama di presigned URL.

Batas `throttle:audio` default 120 permintaan/menit per pengguna/IP (dapat diubah lewat
`AUDIO_RATE_LIMIT`). Satu pendengar memakai beberapa permintaan per bab, jadi batas ini
aman untuk satu orang, tetapi naikkan bila banyak pendengar berbagi satu IP (NAT kantor).

## Asumsi

- Bahasa antarmuka Indonesia; kolom `language`/`locale` disiapkan untuk multibahasa.
- Konten gratis pada Fase 1: `is_free` tetap ada dan `EntitlementService` sudah aktif,
  tetapi `ENTITLEMENT_ENFORCEMENT=false`. Ubah ke `true` untuk mengunci bab berbayar.
- Satu audio aktif per bab; audio lama otomatis berstatus `archived` saat upload baru.
- TTS hanya disimpan sebagai metadata (`source_type`, provider, voice, model); tidak ada
  integrasi TTS pada Fase 1.
- Transcode ffmpeg bersifat opsional: berjalan bila `FFMPEG_PATH` diisi dan executable.
  Tanpa itu, file yang diunggah dipakai apa adanya setelah metadata dibaca.
- CDN untuk sampul diatur lewat `MEDIA_CDN_URL`; audio selalu lewat signed URL, bukan CDN publik.
- Scheduler (`schedule:work`) harus berjalan agar status `scheduled` berubah menjadi
  `published` tepat waktu.
- Pemutar menyimpan posisi tiap 15 detik saat diputar, saat pause, seek, ganti bab,
  tab disembunyikan, dan saat halaman ditutup.
- Angka "populer" memakai penghitung `books.popularity` yang naik setiap detail dibuka;
  cukup untuk Fase 1, akan diganti agregasi analitik pada Fase 2.

## Ditunda ke Fase 2 dan 3

**Fase 2 (struktur sudah ada, UI/aktivasi belum):** entitlement berbayar dan langganan
(cek akses aktif), transaksi &amp; pembayaran, komentar dan ulasan (tabel + model ada),
unduhan offline, portal penulis, rekomendasi personal, laporan analitik lebih kaya,
multi-bahasa antarmuka.

**Fase 3 (di luar ruang lingkup sekarang):** aplikasi Android (Kotlin + Compose + Media3,
memakai kontrak `/api/v1` yang sama), HLS/adaptive streaming, push notification,
integrasi TTS otomatis, pencarian full-text khusus, DRM audio.

## Catatan verifikasi

- Backend: `php artisan test` → 50 passed (223 assertions). `./vendor/bin/pint` bersih.
- Frontend: `npm run typecheck`, `npm test` (9 passed), `npm run build` berhasil.
- Alur API diuji manual dengan curl: login pembaca → daftar bab → `POST audio-access`
  (URL bertanda tangan) → stream `Range: bytes=0-99` menjawab `206 Partial Content`
  (`Content-Range: bytes 0-99/352844`) → `PUT /progress` mode `listen` tersimpan.
- SPA diuji di browser pada host pratinjau: Beranda menampilkan 4 seksi (Pilihan editor,
  Terbaru, Genre, Paling banyak dibaca); halaman detail menampilkan 5 bab dan tombol
  Baca/Dengarkan; reader menampilkan isi bab, kontrol pengaturan, bookmark, dan tombol
  dengarkan; pemutar memutar audio (durasi 8 detik, tanpa error) dan membuka player
  penuh dengan kontrol lengkap; login berhasil dan Perpustakaan menampilkan 1 buku pada
  tab "Sedang didengarkan".
- Temuan yang sudah diperbaiki saat verifikasi: cache beranda tidak boleh menyimpan
  objek resource (hanya array), URL sampul harus relatif agar aman di HTTPS/proxy, dan
  URL audio memakai HMAC (bukan signed URL yang terikat host) supaya tetap valid di
  belakang proxy atau CDN.

Catatan menjalankan dev server di sandbox/pratinjau: hostname pratinjau harus diizinkan
lewat environment, bukan di config, misalnya
`VITE_ALLOWED_HOSTS=host-pratinjau.example npm run dev`.
