# Rancangan Produk & Arsitektur Teknis
## Platform Perpustakaan Digital dan Audiobook Berbasis Bab

> **Status dokumen:** Rancangan awal / product & technical blueprint  
> **Versi:** 1.0  
> **Tanggal:** 14 Desember 2026  
> **Nama produk:** Belum ditentukan (selanjutnya disebut **Platform**)  
> **Referensi fungsi:** Fizzo Novel; desain, identitas merek, dan implementasi harus dibuat orisinal.

---

## 1. Ringkasan Eksekutif

Platform adalah aplikasi membaca dan mendengarkan buku digital. Pengguna dapat menjelajahi katalog, membuka halaman detail buku, membaca isi buku per bab, atau mendengarkan audiobook dari bab yang sama. Setiap bab dapat memiliki teks, satu atau beberapa berkas audio, serta informasi durasi dan status akses.

Produk dirancang **mobile-first**, tetapi tetap nyaman digunakan melalui desktop. Pengalaman inti harus konsisten antara web/PWA dan aplikasi Android. Kemajuan membaca dan mendengarkan disimpan di akun sehingga pengguna dapat melanjutkan aktivitasnya dari perangkat yang berbeda.

### Sasaran produk

1. Membuat katalog buku yang menarik, mudah dicari, dan mudah dikelola.
2. Menyediakan pengalaman membaca yang nyaman dan dapat disesuaikan.
3. Menyediakan audiobook dengan pemutar yang stabil, dibagi per bab.
4. Menyimpan posisi baca dan posisi audio secara otomatis.
5. Memberi admin kendali atas buku, bab, audio, pengguna, dan publikasi.
6. Menyiapkan fondasi untuk penulis, langganan premium, unduhan offline, dan rekomendasi personal pada tahap berikutnya.

### Prinsip produk

- **Satu buku, dua cara menikmati:** baca teks atau dengarkan audio.
- **Per bab:** teks, audio, status akses, dan kemajuan dikelola per bab.
- **Mobile-first:** navigasi, tombol, dan player dioptimalkan untuk layar ponsel.
- **Resume anywhere:** kemajuan tersimpan otomatis dan dapat dilanjutkan.
- **Content-first:** sampul, sinopsis, kategori, dan bab harus mudah ditemukan.
- **Rights-first:** konten dan audio hanya diterbitkan jika hak penggunaannya jelas.

---

## 2. Acuan Fitur dan Batasan

Fizzo digunakan sebagai acuan kategori pengalaman, bukan sebagai desain yang harus disalin. Halaman Google Play Fizzo menyebutkan fitur katalog cerita, perpustakaan pribadi, akses offline, kustomisasi halaman baca, audiobook, rekomendasi, serta komentar/komunitas. Fitur-fitur tersebut menjadi referensi untuk menentukan arah produk.

Sumber acuan:
- [Fizzo Novel di Google Play Indonesia](https://play.google.com/store/apps/details?id=e.books.reading.apps&hl=id&gl=ID)

**Batasan penting:** jangan menggunakan nama, logo, ilustrasi, teks, atau aset Fizzo. Gunakan identitas visual dan pengalaman pengguna yang dirancang sendiri.

---

## 3. Asumsi Rancangan Awal

Agar rancangan dapat langsung diterjemahkan menjadi pekerjaan pengembangan, dokumen ini memakai asumsi berikut:

| Area | Asumsi awal | Catatan |
|---|---|---|
| Bahasa | Bahasa Indonesia | Struktur data disiapkan agar dapat mendukung bahasa lain. |
| Perangkat | Web responsif/PWA dan Android | Android memakai aplikasi native untuk pengalaman audio terbaik. |
| Pengelola konten | Admin/editor internal | Portal penulis dapat ditambahkan pada fase berikutnya. |
| Bentuk buku | Novel, cerita berseri, buku digital | Kategori dapat diperluas. |
| Format teks | Teks per bab | Konten disimpan sebagai HTML yang telah disanitasi. |
| Format audio | Satu audio utama per bab pada MVP | Data model dapat mendukung beberapa kualitas/versi. |
| Sumber audio | Rekaman narator atau TTS | Jenis sumber disimpan sebagai metadata. |
| Monetisasi | Belum diaktifkan pada MVP | Hak akses dan modul transaksi disiapkan agar bisa ditambahkan. |
| Unduhan | Belum wajib pada rilis pertama | Audio streaming menjadi prioritas; unduhan menyusul. |

---

## 4. Pengguna dan Kebutuhannya

### 4.1 Pembaca / pendengar

Membutuhkan katalog yang mudah dijelajahi, sinopsis yang jelas, daftar bab, pengalaman membaca yang nyaman, pemutar audio yang mudah digunakan, serta kemampuan melanjutkan bab terakhir.

### 4.2 Admin konten / editor

Membutuhkan proses untuk membuat buku, mengelola metadata dan sampul, menulis atau mengunggah teks per bab, mengunggah audio per bab, memeriksa kualitas, menjadwalkan publikasi, dan melihat laporan sederhana.

### 4.3 Penulis (fase berikutnya)

Membutuhkan ruang menulis, menyimpan draf, mengirim bab untuk ditinjau, melihat status editorial, dan memantau performa karya. Peran ini tidak perlu dibangun sebelum alur admin dan pembaca stabil.

---

## 5. Peta Navigasi dan Struktur Informasi

### Navigasi utama aplikasi pembaca

1. **Beranda** — rekomendasi editor, populer, terbaru, lanjutkan membaca/mendengarkan.
2. **Jelajah** — kategori, genre, koleksi, pencarian, filter.
3. **Perpustakaan** — favorit, sedang dibaca, sedang didengarkan, riwayat, unduhan.
4. **Profil** — akun, preferensi, notifikasi, bantuan, kebijakan, keluar.

Pada layar ponsel gunakan bottom navigation. Pada desktop gunakan sidebar atau top navigation sesuai lebar layar.

### Peta halaman

```mermaid
flowchart TD
    A[Beranda] --> B[Jelajah / Kategori]
    A --> C[Detail Buku]
    B --> C
    C --> D[Daftar Bab]
    C --> E[Baca Bab]
    C --> F[Putar Audiobook]
    D --> E
    D --> F
    E --> G[Player Mini]
    F --> H[Player Penuh]
    G --> H
    H --> I[Daftar Bab / Berikutnya]
    A --> J[Perpustakaan]
    J --> C
    A --> K[Profil]
```

---

## 6. Rancangan Frontend dan UX

### 6.1 Beranda

**Tujuan:** membantu pengguna menemukan cerita baru dan kembali ke buku yang sedang dinikmati.

Komponen utama:
- Header: logo produk, sapaan singkat, ikon pencarian, foto/avatar akun.
- Banner pilihan editor atau buku unggulan.
- Lanjutkan membaca / mendengarkan dengan progress bar.
- Populer minggu ini.
- Rekomendasi berdasarkan genre yang disukai.
- Buku terbaru dan bab terbaru.
- Koleksi tematik seperti “Cerita pendek”, “Fantasi”, atau “Inspiratif”.

**Perilaku UX:** kartu buku membuka halaman detail; bagian lanjutkan membuka mode terakhir (baca atau audio) dan bab terakhir yang aktif.

### 6.2 Jelajah dan pencarian

Fitur:
- Pencarian berdasarkan judul, penulis, kata kunci, atau genre.
- Filter genre, status (tamat/berjalan), format (teks/audio), dan urutan (populer/terbaru/teratas).
- Riwayat pencarian dan kata kunci populer.
- Empty state yang menjelaskan bahwa hasil tidak ditemukan.

### 6.3 Kartu buku

Informasi minimum:
- Sampul rasio potret.
- Judul buku.
- Nama penulis.
- Satu atau dua label genre.
- Status: tamat / berjalan.
- Indikator format: tersedia untuk dibaca, tersedia audio, atau keduanya.

Kartu tidak perlu menampilkan terlalu banyak angka. Rating dan jumlah pembaca dapat ditambahkan saat data sudah cukup.

### 6.4 Halaman detail buku

Susunan konten:
1. Sampul, judul, penulis, genre, status, dan rating (jika diaktifkan).
2. Sinopsis dengan tombol “Selengkapnya”.
3. Tombol utama **Baca Sekarang** dan **Dengarkan**.
4. Informasi jumlah bab dan tanggal pembaruan.
5. Daftar bab: nomor, judul, tanggal, durasi audio, status gratis/terkunci, dan indikator selesai.
6. Rekomendasi buku serupa.
7. Ulasan/komentar (fase berikutnya jika moderasi belum siap).

Jika pengguna menekan Dengarkan, sistem memulai audio dari bab pertama yang dapat diakses atau melanjutkan progress audio sebelumnya.

### 6.5 Layar membaca

Fokus utama adalah keterbacaan, bukan dekorasi.

Kontrol yang disediakan:
- Ukuran huruf dan tinggi baris.
- Jenis huruf yang nyaman dibaca.
- Tema terang, sepia, dan gelap.
- Lebar area teks dan margin.
- Navigasi bab sebelumnya/berikutnya.
- Bookmark posisi/paragraf.
- Tombol Dengarkan Bab Ini.
- Simpan progress otomatis.

Progress teks disimpan berdasarkan bab dan posisi paragraf/karakter. Jangan mengandalkan posisi scroll layar semata karena ukuran layar dan font dapat berubah.

### 6.6 Pemutar audiobook

Player merupakan fitur inti dan harus konsisten di seluruh aplikasi.

**Mini-player:** tampil di atas bottom navigation saat audio aktif atau dijeda. Menampilkan sampul kecil, judul buku/bab, tombol play/pause, dan akses ke player penuh.

**Player penuh:**
- Sampul buku atau ilustrasi audio.
- Judul buku dan judul bab.
- Progress bar yang dapat digeser.
- Waktu berjalan dan sisa durasi.
- Play/pause.
- Mundur dan maju 15 detik.
- Bab sebelumnya dan berikutnya.
- Kecepatan 0,75x sampai 2,0x.
- Sleep timer: 15, 30, 45, 60 menit atau akhir bab.
- Daftar bab / antrean pemutaran.
- Indikator audio sedang buffering atau gagal dimuat.

**Aturan player:**
- Saat bab selesai, lanjutkan ke bab berikutnya yang dapat diakses; jika tidak ada, tampilkan status selesai.
- Posisi audio disimpan berkala dan saat pengguna menjeda/keluar.
- Jika jaringan terputus, tampilkan opsi coba lagi. Jangan menghapus progress.
- Saat pengguna membuka buku lain, konfirmasi atau ganti pemutaran sesuai aturan produk.
- Kecepatan dan sleep timer disimpan sebagai preferensi pengguna.
- Pada Android, dukung kontrol notifikasi dan lock screen.

### 6.7 Perpustakaan pribadi

Tab/segmen yang disarankan:
- Semua.
- Favorit.
- Sedang dibaca.
- Sedang didengarkan.
- Selesai.
- Unduhan (ketika fitur offline sudah tersedia).

### 6.8 Profil dan pengaturan

- Data akun dan foto profil.
- Genre pilihan.
- Tema aplikasi.
- Bahasa.
- Preferensi player (kecepatan, timer default).
- Pengelolaan perangkat/sesi.
- Kebijakan privasi, syarat penggunaan, bantuan, dan hapus akun.

---

## 7. Arah Visual / Design System

Gunakan pendekatan **editorial modern**: tampilan bersih seperti perpustakaan digital, dengan ruang kosong yang cukup dan sampul buku menjadi fokus visual.

### Palet awal

| Token | Warna | Penggunaan |
|---|---|---|
| `primary` | `#6254D8` | Tombol utama, tautan aktif, indikator terpilih |
| `ink` | `#202033` | Teks utama |
| `paper` | `#F7F6F2` | Latar terang |
| `surface` | `#FFFFFF` | Kartu dan panel |
| `muted` | `#77778A` | Teks sekunder |
| `border` | `#E7E5EE` | Garis pembatas |
| `success` | `#25845A` | Status berhasil |
| `warning` | `#B7791F` | Status perhatian |

Sediakan dark mode dengan token warna terpisah, bukan sekadar membalik warna.

### Tipografi

- UI: Inter atau font sans-serif setara.
- Area membaca: Literata, Lora, atau serif yang mudah dibaca.
- Judul buku: gunakan bobot dan ukuran yang menonjol tanpa membuat kartu terlalu padat.

### Aturan komponen

- Tinggi area sentuh tombol minimal sekitar 44–48 px.
- Radius kartu konsisten (misalnya 12–16 px).
- Gunakan skeleton loading untuk daftar buku dan detail.
- Sediakan empty state, error state, dan offline state.
- Pastikan kontras teks memadai dan kontrol dapat dipahami pembaca layar.
- Jangan mengandalkan warna saja untuk menyampaikan status.

### Breakpoint awal

| Ukuran | Rekomendasi |
|---|---|
| < 640 px | Mobile: bottom navigation, 2 kolom kartu jika sampul masih terbaca |
| 640–1023 px | Tablet: grid 3 kolom, panel player lebih lebar |
| ≥ 1024 px | Desktop: navigasi lebar, grid 4–6 kolom, area detail lebih lega |

---

## 8. Rancangan Backend dan Arsitektur

### 8.1 Arsitektur yang direkomendasikan

Gunakan **modular monolith** pada tahap awal. Satu aplikasi Laravel menangani domain utama, autentikasi, API, admin, dan proses latar belakang. Aplikasi Android serta frontend web menggunakan backend yang sama.

```mermaid
flowchart LR
    W[Web Reader / PWA<br/>Vue 3] --> API[Laravel 13<br/>REST API + Admin]
    A[Android App<br/>Kotlin + Jetpack Compose] --> API
    API --> DB[(MySQL 8.4)]
    API --> R[(Redis Cache / Queue)]
    API --> S3[(Object Storage S3-compatible)]
    S3 --> CDN[CDN untuk sampul & audio]
    R --> Q[Queue Workers]
    Q --> S3
    Q --> DB
```

### 8.2 Stack teknologi

| Lapisan | Teknologi | Alasan |
|---|---|---|
| Backend | Laravel 13 / PHP 8.3+ | Ekosistem matang, API, autentikasi, queue, validasi, dan admin |
| Frontend web | Vue 3 + TypeScript + Tailwind CSS | Komponen reaktif, konsistensi UI, responsif |
| Integrasi web-admin | Inertia.js | Mengurangi kompleksitas pemisahan frontend dan backend untuk admin |
| API | REST API `/api/v1` | Satu kontrak untuk web dan Android |
| Android | Kotlin + Jetpack Compose | Pengalaman native, kontrol audio sistem, dan background playback |
| Audio Android | AndroidX Media3 / ExoPlayer | Pemutaran audio dan integrasi media notification |
| Database | MySQL 8.4 | Relasional dan mudah dioperasikan |
| Cache / queue | Redis | Cache katalog, rate limit, dan antrean proses audio |
| File media | Object storage S3-compatible | Menyimpan sampul, audio, dan file unduhan |
| Distribusi media | CDN | Mengurangi beban server aplikasi dan mempercepat audio |
| Dokumentasi API | OpenAPI | Kontrak API untuk frontend dan Android |

Dokumentasi resmi Laravel: [laravel.com](https://laravel.com/). Laravel 13 memerlukan PHP 8.3 atau lebih baru. Untuk proyek baru, gunakan versi PHP yang masih didukung dan jangan memulai dengan Laravel 8/PHP 8.1.

### 8.3 Modul backend

1. **Authentication & Account** — registrasi, login, verifikasi email, reset password, profil, sesi perangkat.
2. **Catalog** — buku, penulis, genre, tag, koleksi, pencarian, rekomendasi editorial.
3. **Chapter Management** — teks per bab, urutan, status draf/publikasi, versi revisi.
4. **Audio Management** — unggah, metadata audio, proses validasi, status transcode, durasi, kualitas.
5. **Library & Progress** — favorit, status koleksi, progress membaca dan mendengarkan.
6. **Player Delivery** — pemeriksaan hak akses, URL audio sementara, metadata playback.
7. **Comments & Reviews** — komentar, rating, pelaporan, moderasi (fase berikutnya).
8. **Entitlement & Transaction** — status gratis/premium, langganan, transaksi (dinonaktifkan sampai model bisnis diputuskan).
9. **Notification** — notifikasi bab baru, status akun, dan pengumuman.
10. **Admin & Audit** — dashboard, manajemen pengguna, log aktivitas, laporan, dan kontrol publikasi.

### 8.4 Alur penerbitan konten

1. Admin membuat data buku dan mengunggah sampul.
2. Admin menambahkan bab dengan nomor urut dan judul.
3. Admin memasukkan teks atau mengunggah berkas sumber teks.
4. Admin mengunggah audio untuk bab tersebut.
5. Backend memeriksa ekstensi, MIME type, ukuran, checksum, dan status file.
6. Audio diproses/ditranscode jika diperlukan oleh worker queue.
7. Admin mendengarkan sampel dan memeriksa teks serta audio.
8. Admin menerbitkan bab. Bab hanya muncul pada aplikasi setelah status publikasi aktif.
9. Sistem memperbarui katalog, jumlah bab, dan cache.

Status konten yang disarankan: `draft`, `in_review`, `scheduled`, `published`, `archived`.

Status audio: `uploading`, `processing`, `ready`, `failed`, `archived`.

---

## 9. Model Data / Database

Relasi inti dirancang agar satu buku dapat memiliki banyak bab dan setiap bab dapat memiliki audio sendiri.

### 9.1 Entitas utama

| Tabel | Fungsi | Kolom penting |
|---|---|---|
| `users` | Akun pengguna | `id`, `name`, `email`, `password`, `status` |
| `authors` | Profil penulis | `id`, `name`, `slug`, `bio`, `avatar_path` |
| `books` | Metadata buku | `id`, `author_id`, `title`, `slug`, `synopsis`, `cover_path`, `status`, `age_rating` |
| `genres` | Kategori/genre | `id`, `name`, `slug` |
| `book_genres` | Relasi buku dan genre | `book_id`, `genre_id` |
| `chapters` | Isi per bab | `id`, `book_id`, `chapter_number`, `title`, `content_html`, `word_count`, `status`, `is_free` |
| `chapter_audios` | Audio per bab | `id`, `chapter_id`, `storage_key`, `source_type`, `duration_seconds`, `mime_type`, `bitrate`, `file_size`, `status` |
| `user_library` | Buku di perpustakaan pengguna | `user_id`, `book_id`, `library_status`, `is_favorite` |
| `user_progress` | Progress baca/dengar | `user_id`, `book_id`, `chapter_id`, `mode`, `position_value`, `progress_percent`, `updated_at` |
| `bookmarks` | Penanda baca | `id`, `user_id`, `chapter_id`, `position_value`, `note` |
| `reviews` | Ulasan buku | `id`, `user_id`, `book_id`, `rating`, `body`, `status` |
| `comments` | Komentar pembaca | `id`, `user_id`, `chapter_id`, `body`, `status` |
| `entitlements` | Hak akses konten | `id`, `user_id`, `book_id`, `access_type`, `starts_at`, `expires_at` |
| `subscriptions` | Langganan | `id`, `user_id`, `plan_id`, `status`, `starts_at`, `ends_at` |
| `transactions` | Pembayaran | `id`, `user_id`, `provider`, `amount`, `currency`, `status`, `reference` |
| `audit_logs` | Jejak tindakan admin | `id`, `actor_id`, `action`, `target_type`, `target_id`, `metadata` |

Tabel transaksi, subscription, dan entitlement dapat dibuat pada fase awal sebagai fondasi, tetapi antarmuka pembayaran jangan diaktifkan sampai model bisnis, penyedia pembayaran, refund, pajak, dan ketentuan akses diputuskan.

### 9.2 Relasi inti

```mermaid
erDiagram
    AUTHORS ||--o{ BOOKS : writes
    BOOKS ||--o{ CHAPTERS : contains
    BOOKS }o--o{ GENRES : categorized_as
    CHAPTERS ||--o{ CHAPTER_AUDIOS : has
    USERS ||--o{ USER_LIBRARY : owns
    BOOKS ||--o{ USER_LIBRARY : saved_in
    USERS ||--o{ USER_PROGRESS : tracks
    CHAPTERS ||--o{ USER_PROGRESS : resumes_at
    USERS ||--o{ BOOKMARKS : creates
    CHAPTERS ||--o{ BOOKMARKS : marked_at
    USERS ||--o{ REVIEWS : writes
    BOOKS ||--o{ REVIEWS : receives
```

### 9.3 Aturan data penting

- `books.slug` unik dan stabil untuk URL.
- Kombinasi `book_id + chapter_number` harus unik.
- Audio harus terhubung ke satu bab; jangan menyimpan URL publik permanen sebagai sumber utama.
- Simpan `storage_key`, bukan URL CDN yang dapat berubah.
- `user_progress.mode` membedakan `read` dan `listen`; progress membaca tidak boleh menimpa progress audio.
- Simpan posisi audio dalam detik dan progress membaca sebagai posisi karakter/paragraf yang stabil.
- Gunakan soft delete atau status arsip untuk konten yang pernah diterbitkan agar riwayat pengguna tidak rusak.
- Gunakan indeks pada slug, status, genre, `book_id`, `chapter_number`, dan pasangan user/content.

---

## 10. Desain Audio dan Pengiriman Media

### 10.1 File audio per bab

Setiap bab memiliki file audio mandiri. Contoh struktur penyimpanan:

```text
media/
  books/{book_id}/
    cover/{cover_version}.webp
    chapters/{chapter_id}/
      audio-main.m4a
      audio-low.mp3
```

Struktur di atas adalah contoh object key, bukan direktori publik pada server web.

Rekomendasi awal:
- Rekaman narator: AAC/M4A atau MP3.
- Audio suara mono dengan bitrate yang dioptimalkan untuk suara manusia.
- Pertahankan master audio berkualitas tinggi di penyimpanan privat.
- Buat versi distribusi terkompresi untuk streaming.
- Simpan durasi, codec, bitrate, ukuran file, checksum, dan status proses.

### 10.2 Streaming

- File audio disimpan pada object storage, bukan di database.
- Pengguna meminta akses audio melalui API.
- Backend memeriksa status bab dan hak akses pengguna.
- Backend memberikan signed URL yang terbatas waktu atau token akses media.
- Audio disajikan melalui CDN dengan dukungan HTTP Range agar pengguna dapat melanjutkan atau menggeser posisi audio.
- Gunakan URL privat yang kedaluwarsa; jangan membuka bucket seluruhnya ke publik.

Untuk MVP, satu file audio per bab dengan HTTP Range sudah cukup. HLS/adaptive streaming dapat ditambahkan bila ukuran file, jaringan, atau kebutuhan kualitas adaptif mengharuskannya.

### 10.3 Pemutaran latar belakang

- **Web/PWA:** gunakan HTML audio dan Media Session API pada browser yang mendukung. Kemampuan background playback dapat berbeda antar-browser dan sistem operasi.
- **Android:** gunakan AndroidX Media3/ExoPlayer dengan media session dan foreground playback service agar audio dapat terus berjalan saat layar mati serta dikendalikan dari notifikasi/lock screen.
- Simpan progress setiap interval yang wajar, ketika pause, ketika seek, dan ketika bab berganti.

### 10.4 Audio rekaman atau TTS

Sistem data sebaiknya mendukung keduanya:
- `source_type = human_narration`
- `source_type = generated_tts`

Jika TTS dipilih, simpan provider, voice ID, bahasa, versi model, dan status generasi. Pastikan lisensi suara dan hak penggunaan komersial sesuai dengan ketentuan penyedia. Jangan mengubah teks menjadi audio untuk konten yang haknya tidak dimiliki.

---

## 11. Rancangan API

Semua endpoint aplikasi memakai prefix `/api/v1`. Format respons konsisten dan menyediakan pagination.

| Method | Endpoint | Fungsi |
|---|---|---|
| `POST` | `/auth/register` | Registrasi |
| `POST` | `/auth/login` | Login |
| `POST` | `/auth/logout` | Logout/revoke token |
| `GET` | `/home` | Data beranda |
| `GET` | `/books` | Katalog dan filter |
| `GET` | `/books/{slug}` | Detail buku |
| `GET` | `/books/{book}/chapters` | Daftar bab |
| `GET` | `/chapters/{chapter}` | Isi bab yang dapat diakses |
| `POST` | `/chapters/{chapter}/audio-access` | Pemeriksaan akses dan URL audio sementara |
| `GET` | `/library` | Perpustakaan pengguna |
| `POST` | `/library/{book}` | Tambah buku ke perpustakaan |
| `DELETE` | `/library/{book}` | Hapus dari perpustakaan |
| `GET` | `/progress` | Ambil progress |
| `PUT` | `/progress` | Simpan progress baca/dengar |
| `GET` | `/bookmarks` | Daftar bookmark |
| `POST` | `/bookmarks` | Buat bookmark |
| `DELETE` | `/bookmarks/{id}` | Hapus bookmark |
| `GET` | `/genres` | Daftar genre |
| `GET` | `/search` | Pencarian |
| `GET` | `/me` | Profil pengguna |
| `PUT` | `/me/preferences` | Preferensi pengguna |

### Contoh payload progress

```json
{
  "book_id": 120,
  "chapter_id": 982,
  "mode": "listen",
  "position_value": 436,
  "progress_percent": 38.4,
  "device_id": "device-local-id"
}
```

`position_value` berarti detik untuk mode `listen`, sedangkan untuk mode `read` sistem harus memakai format posisi teks yang didefinisikan secara konsisten. Validasi bahwa bab tersebut benar-benar milik buku terkait.

### Standar API

- Gunakan autentikasi token untuk aplikasi Android dan sesi aman untuk web.
- Validasi input pada server, bukan hanya frontend.
- Terapkan rate limit untuk login, pencarian, komentar, dan endpoint progress.
- Gunakan HTTP status yang tepat dan pesan error yang konsisten.
- Dokumentasikan schema request/response dengan OpenAPI.
- Jangan mengirim isi bab berbayar atau URL audio sebelum pemeriksaan entitlement selesai.

---

## 12. Panel Admin / CMS

### Menu admin

1. Dashboard.
2. Buku.
3. Penulis.
4. Genre dan kategori.
5. Bab dan editor teks.
6. Audio bab.
7. Publikasi dan penjadwalan.
8. Pengguna.
9. Komentar dan laporan (ketika fitur komunitas diaktifkan).
10. Laporan penggunaan.
11. Pengaturan aplikasi.
12. Role, permission, dan audit log.

### Dashboard admin

Ringkasan yang disarankan:
- Jumlah buku terbit.
- Jumlah bab terbit.
- Bab yang belum memiliki audio.
- Audio yang gagal diproses.
- Pengguna aktif.
- Buku dan bab paling banyak dibaca/didengarkan.
- Aktivitas admin terbaru.

### Hak akses

| Role | Hak akses |
|---|---|
| Super Admin | Semua konfigurasi dan seluruh data |
| Admin Konten | Buku, bab, audio, genre, publikasi |
| Editor | Meninjau dan mengubah draf, tidak mengelola role |
| Moderator | Komentar, ulasan, dan laporan pengguna |
| Analyst | Melihat laporan tanpa mengubah konten |

Gunakan permission berbasis kemampuan, bukan hanya menyembunyikan menu di frontend. Semua tindakan penting tetap diperiksa di backend.

---

## 13. Keamanan, Privasi, dan Hak Cipta

1. Pakai HTTPS untuk semua koneksi.
2. Hash password dengan mekanisme bawaan Laravel; jangan menyimpan password asli.
3. Terapkan role/permission dan policy pada setiap resource.
4. Validasi MIME type dan ukuran unggahan; jangan percaya ekstensi file saja.
5. Simpan audio dan file privat di object storage; gunakan signed URL berumur pendek.
6. Sanitasi HTML bab untuk mencegah XSS.
7. Terapkan rate limit, proteksi CSRF pada sesi web, serta pembatasan percobaan login.
8. Simpan audit log bagi perubahan konten, hak akses, dan transaksi.
9. Siapkan backup database otomatis dan kebijakan retensi backup.
10. Sediakan proses penghapusan akun dan penanganan permintaan data pengguna.
11. Publikasikan kebijakan privasi, syarat penggunaan, aturan moderasi, dan mekanisme pengaduan.
12. Pastikan hak cipta teks, sampul, ilustrasi, dan rekaman audio telah diperoleh sebelum dipublikasikan.
13. Tinjau kepatuhan terhadap peraturan perlindungan data pribadi dan ketentuan distribusi aplikasi yang berlaku di wilayah operasi.

---

## 14. Monetisasi (Belum Diaktifkan pada MVP)

Pilihan yang dapat dipertimbangkan setelah produk dan audiens tervalidasi:

- **Gratis dengan iklan:** konten gratis didukung iklan; perlu aturan frekuensi agar tidak merusak pengalaman membaca/mendengar.
- **Premium berlangganan:** akses katalog atau fitur tertentu berdasarkan masa aktif.
- **Beli per buku:** pengguna membeli akses permanen atau sesuai periode lisensi.
- **Koin/akses bab:** model mikrotransaksi untuk bab tertentu; memerlukan ledger transaksi yang dapat diaudit.
- **Konten eksklusif:** karya tertentu hanya tersedia untuk pelanggan atau pengguna yang memiliki entitlement.

Jangan mencampur saldo, pembayaran, dan hak akses dalam satu kolom. Transaksi keuangan harus memiliki status, referensi provider, nominal, mata uang, dan jejak perubahan yang jelas.

---

## 15. Rekomendasi, Pencarian, dan Analitik

### Tahap awal

Gunakan rekomendasi editorial yang dapat dikelola admin: pilihan editor, populer, terbaru, dan koleksi genre. Ini lebih mudah diawasi daripada langsung membangun algoritma personal.

### Tahap lanjutan

Rekomendasi personal dapat menggunakan sinyal seperti genre favorit, buku yang disimpan, bab yang diselesaikan, serta preferensi baca/dengar. Jangan menyimpulkan preferensi sensitif dari perilaku pengguna.

### Event analitik minimum

- `book_impression`
- `book_open`
- `chapter_open`
- `reading_started`
- `reading_progress`
- `audio_started`
- `audio_paused`
- `audio_completed`
- `audio_error`
- `book_saved`
- `search_performed`

Analitik dipakai untuk meningkatkan produk, bukan untuk mengumpulkan data yang tidak diperlukan. Hindari menyimpan teks pribadi atau isi catatan pengguna dalam event analitik.

---

## 16. Infrastruktur dan Deployment

### Lingkungan produksi yang disarankan

- Linux server / container hosting.
- Nginx sebagai reverse proxy/web server.
- PHP-FPM dengan versi PHP yang didukung Laravel 13.
- MySQL 8.4.
- Redis untuk cache dan queue.
- Object storage S3-compatible untuk sampul dan audio.
- CDN untuk distribusi media.
- Worker terpisah untuk antrean proses audio dan notifikasi.
- Monitoring error aplikasi, penggunaan CPU/RAM, database, queue, dan storage.

### Lingkungan pengembangan

- Local development dengan Docker atau stack lokal yang mendukung PHP 8.3+.
- File `.env` tidak boleh masuk ke Git.
- Pisahkan environment `local`, `staging`, dan `production`.
- Gunakan migration dan seeder untuk struktur database.
- Jalankan test otomatis sebelum deployment.
- Simpan secret di environment/secret manager, bukan dalam source code.

### Backup

- Backup database terjadwal.
- Versioning atau backup object storage untuk media penting.
- Uji pemulihan backup secara berkala; backup yang belum pernah diuji belum dapat dianggap siap.

---

## 17. Tahapan Pengembangan

### Fase 0 — Validasi produk dan desain

- Tetapkan nama dan identitas visual.
- Validasi sumber dan hak penggunaan konten.
- Putuskan audio rekaman atau TTS untuk rilis awal.
- Buat wireframe dan prototype alur utama.
- Susun design system dan spesifikasi API.

**Hasil:** prototype UI, backlog MVP, dan keputusan produk awal.

### Fase 1 — MVP pembaca dan admin

- Login/registrasi.
- Beranda, katalog, genre, pencarian dasar.
- Detail buku dan daftar bab.
- Reader teks dengan pengaturan font/tema.
- Upload dan streaming audio per bab.
- Player mini dan player penuh.
- Progress baca/dengar.
- Perpustakaan pribadi dan favorit.
- Admin buku, bab, audio, dan publikasi.

**Kriteria selesai:** admin dapat menerbitkan satu buku lengkap dengan beberapa bab dan audio; pengguna dapat membaca, mendengarkan tiap bab, dan melanjutkan dari progress terakhir.

### Fase 2 — Aplikasi Android dan pengalaman lanjutan

- Android Kotlin + Jetpack Compose.
- Background playback, notifikasi media, lock screen.
- Integrasi API dan sinkronisasi progress.
- Cache metadata dan penanganan jaringan tidak stabil.
- Unduhan offline dengan aturan hak akses.
- Push notification.

### Fase 3 — Komunitas dan monetisasi

- Komentar, rating, laporan, dan moderasi.
- Portal penulis dan alur editorial.
- Premium/entitlement/pembayaran.
- Dashboard analitik dan rekomendasi personal.

**Prinsip:** jangan menunda peluncuran MVP hanya karena fitur fase 3 belum tersedia.

---

## 18. Kriteria Penerimaan (Acceptance Criteria)

### Katalog dan detail
- Pengguna dapat melihat daftar buku yang sudah terbit.
- Buku dapat difilter berdasarkan genre dan dicari berdasarkan judul.
- Detail buku menampilkan sinopsis, penulis, status, dan daftar bab.

### Reader
- Bab dapat dibuka sesuai hak akses.
- Pengguna dapat mengubah ukuran font dan tema.
- Progress baca tersimpan dan dapat dilanjutkan.

### Audiobook
- Setiap bab yang memiliki audio menampilkan durasi dan status audio.
- Pengguna dapat play, pause, seek, mengatur kecepatan, dan berpindah bab.
- Progress audio tidak menimpa progress membaca.
- Audio dapat dilanjutkan setelah aplikasi ditutup/dibuka kembali.
- Android mendukung playback saat layar mati pada fase aplikasi native.

### Admin
- Admin dapat membuat, mengubah, mengarsipkan, dan menerbitkan buku.
- Admin dapat mengurutkan bab dan memasukkan teks.
- Admin dapat mengunggah audio dan melihat status pemrosesannya.
- Bab yang belum dipublikasikan tidak muncul di katalog publik.
- Perubahan penting tercatat dalam audit log.

### Keamanan
- Pengguna tidak dapat membaca atau mendengar konten yang tidak memiliki hak akses.
- URL audio privat tidak berlaku tanpa batas waktu.
- Unggahan berkas divalidasi di server.
- Endpoint sensitif memiliki autentikasi dan rate limit.

---

## 19. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Hak cipta teks/audio tidak jelas | Konten dapat diturunkan atau menimbulkan sengketa | Verifikasi kepemilikan/lisensi sebelum publikasi |
| File audio besar | Biaya bandwidth dan loading meningkat | Kompresi, CDN, signed URL, dan monitoring bandwidth |
| Audio gagal diputar di latar belakang web | Pengalaman audiobook buruk | Android native Media3 untuk pengalaman penuh |
| Progress tidak sinkron | Pengguna kehilangan posisi | Simpan progress berkala, timestamp, dan aturan konflik |
| Upload audio gagal | Bab tidak siap dipublikasikan | Queue, status proses, retry, dan validasi sebelum publish |
| Konten komentar disalahgunakan | Risiko reputasi dan moderasi | Aktifkan komunitas setelah kebijakan dan moderator siap |
| Terlalu banyak fitur sejak awal | MVP lambat selesai | Batasi MVP pada katalog, reader, audio, progress, dan CMS |

---

## 20. Keputusan yang Perlu Dikonfirmasi Sebelum Implementasi

Bagian ini bukan penghalang untuk membuat prototype. Namun, keputusan berikut akan memengaruhi desain player, biaya server, alur admin, dan model database.

| Pertanyaan | Pilihan | Rekomendasi awal |
|---|---|---|
| 1. Audio per bab | Rekaman suara manusia / TTS / keduanya | Dukung keduanya pada struktur data; pilih satu untuk MVP. |
| 2. Sumber buku | Admin saja / penulis dapat mengirim naskah / pengguna dapat menerbitkan | Admin saja untuk MVP agar kualitas dan hak cipta terkontrol. |
| 3. Akses konten | Semua gratis / freemium / premium | Mulai gratis atau terbatas; monetisasi setelah validasi. |
| 4. Platform rilis pertama | Web/PWA dahulu / Android dahulu / web dan Android bersamaan | Web responsif untuk validasi cepat; Android native untuk pengalaman audio penuh. |
| 5. Offline | Tidak / teks saja / teks dan audio | Tunda unduhan audio hingga aturan lisensi dan kapasitas storage jelas. |
| 6. Nama dan identitas | Nama, logo, warna, target pembaca | Tetapkan sebelum finalisasi UI visual. |

**Pertanyaan paling penting untuk keputusan teknis berikutnya:** apakah audio setiap bab akan berupa **rekaman suara narator manusia**, **suara AI/TTS dari teks**, atau **keduanya**? Pilihan ini menentukan alur produksi konten, kebutuhan storage, biaya pemrosesan, dan desain panel admin.

---

## 21. Referensi Teknis

- [Fizzo Novel — Google Play](https://play.google.com/store/apps/details?id=e.books.reading.apps&hl=id&gl=ID) — referensi kategori fitur pembaca dan audiobook.
- [Laravel Documentation](https://laravel.com/docs) — backend, autentikasi, queue, cache, dan API.
- [Android Media3 Documentation](https://developer.android.com/media/media3) — pemutaran media Android.
- [Media Session API — MDN](https://developer.mozilla.org/en-US/docs/Web/API/MediaSession) — kontrol media pada web.
- [HTTP Range Requests — MDN](https://developer.mozilla.org/en-US/docs/Web/HTTP/Range_requests) — dasar streaming dan seek pada berkas media.

---

## 22. Rekomendasi Akhir

Bangun produk secara bertahap dengan fondasi berikut:

1. **Backend:** Laravel 13 + PHP 8.3+.
2. **Web/PWA:** Vue 3 + TypeScript + Tailwind CSS.
3. **Android:** Kotlin + Jetpack Compose + AndroidX Media3.
4. **Database:** MySQL 8.4.
5. **Audio:** object storage privat + signed URL + CDN + HTTP Range.
6. **MVP:** katalog, detail buku, teks per bab, audio per bab, player, progress, perpustakaan, dan CMS admin.

Arsitektur ini memberikan jalan yang realistis untuk meluncurkan produk lebih dahulu, menguji respons pembaca, lalu menambah aplikasi Android, fitur offline, komunitas, portal penulis, serta monetisasi tanpa harus membongkar sistem inti.
