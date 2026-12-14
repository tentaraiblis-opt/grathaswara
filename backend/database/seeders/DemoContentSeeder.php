<?php

namespace Database\Seeders;

use App\Enums\AudioSourceType;
use App\Enums\AudioStatus;
use App\Enums\ContentStatus;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\Catalog\Models\Genre;
use App\Support\Slugger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo library: 3 authors, 10 published books, chapters with original sample
 * prose and a few short generated audio files so the player can be tried end to
 * end. All identities here are original and generated for development only.
 */
class DemoContentSeeder extends Seeder
{
    private const GENRES = [
        'Fiksi Sastra', 'Misteri', 'Petualangan', 'Puisi', 'Sejarah',
        'Teknologi', 'Pengembangan Diri', 'Cerita Anak', 'Fiksi Ilmiah', 'Esai',
    ];

    public function run(): void
    {
        $genres = collect(self::GENRES)->mapWithKeys(fn (string $name) => [
            $name => Genre::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => 'Kategori '.$name, 'sort_order' => 0],
            ),
        ]);

        $authors = [
            ['Nara Adhiswara', 'Penulis fiksi sastra yang tinggal di Yogyakarta. Menulis tentang kota kecil, ingatan, dan orang-orang yang pulang.'],
            ['Bramantyo Wisesa', 'Penulis misteri dan petualangan. Tertarik pada arsip lama, peta, dan cerita rakyat pesisir.'],
            ['Kirana Larasati', 'Penulis esai dan puisi. Bekerja sebagai editor lepas dan mengajar menulis kreatif.'],
        ];

        $authorModels = collect($authors)->map(fn (array $data) => Author::query()->updateOrCreate(
            ['slug' => Slugger::unique($data[0], Author::class)],
            ['name' => $data[0], 'bio' => $data[1], 'avatar_path' => null],
        ));

        $authorModels = $authorModels->values();

        $books = [
            ['Hujan di Stasiun Tugu', 0, ['Fiksi Sastra'], true, 640],
            ['Arsip yang Hilang', 1, ['Misteri', 'Sejarah'], false, 720],
            ['Peta Pulau Kecil', 1, ['Petualangan'], true, 410],
            ['Surat untuk Kota Tua', 0, ['Fiksi Sastra', 'Sejarah'], true, 380],
            ['Rumah Tanpa Jendela', 2, ['Puisi'], true, 290],
            ['Algoritma Sabar', 1, ['Teknologi', 'Pengembangan Diri'], false, 830],
            ['Anak yang Menghitung Bintang', 2, ['Cerita Anak'], true, 260],
            ['Orbit Terakhir', 0, ['Fiksi Ilmiah'], false, 690],
            ['Menulis Sambil Berjalan', 2, ['Esai', 'Pengembangan Diri'], true, 470],
            ['Takdir Dermaga', 1, ['Misteri', 'Petualangan'], false, 560],
        ];

        foreach ($books as $index => [$title, $authorIndex, $bookGenres, $isCompleted, $popularity]) {
            $slug = Slugger::unique($title, Book::class);

            $book = Book::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'author_id' => $authorModels[$authorIndex]->id,
                    'title' => $title,
                    'synopsis' => $this->synopsis($title),
                    'cover_path' => $this->makeCover($slug, $title, $index),
                    'language' => 'id',
                    'status' => ContentStatus::Published,
                    'published_at' => now()->subDays(40 - ($index * 3)),
                    'age_rating' => in_array('Cerita Anak', $bookGenres, true) ? 7 : 13,
                    'is_completed' => $isCompleted,
                    'popularity' => $popularity,
                ],
            );

            $book->genres()->sync(
                collect($bookGenres)->map(fn ($name) => $genres[$name]->id)->all()
            );

            $chapterCount = 4 + ($index % 4);

            for ($n = 1; $n <= $chapterCount; $n++) {
                $chapter = Chapter::query()->updateOrCreate(
                    ['book_id' => $book->id, 'chapter_number' => $n],
                    [
                        'title' => $this->chapterTitle($index, $n),
                        'content_html' => $this->prose($title, $n),
                        'status' => ContentStatus::Published,
                        'is_free' => true,
                        'published_at' => now()->subDays(30 - $n),
                    ],
                );

                // Every third chapter gets audio so both formats are represented.
                if ($n % 3 === 1 || $n === 1) {
                    $this->attachDemoAudio($book, $chapter);
                }
            }
        }
    }

    private function attachDemoAudio(Book $book, Chapter $chapter): void
    {
        $key = sprintf('books/%d/chapters/%d/audio-main.wav', $book->id, $chapter->id);
        $disk = Storage::disk(config('media.audio_disk'));

        if (! $disk->exists($key)) {
            $disk->put($key, $this->silentWav(8), ['visibility' => 'private']);
        }

        ChapterAudio::query()->updateOrCreate(
            ['chapter_id' => $chapter->id, 'storage_key' => $key],
            [
                'source_type' => AudioSourceType::HumanNarration,
                'duration_seconds' => 8,
                'mime_type' => 'audio/wav',
                'bitrate' => 352,
                'file_size' => $disk->size($key) ?: null,
                'checksum' => hash('sha256', $key),
                'status' => AudioStatus::Ready,
                'language' => 'id',
                'processed_at' => now(),
            ],
        );
    }

    /**
     * Tiny valid mono WAV so the browser can actually play it in development.
     */
    private function silentWav(int $seconds): string
    {
        $sampleRate = 22050;
        $samples = $sampleRate * $seconds;
        $data = '';

        for ($i = 0; $i < $samples; $i++) {
            $value = (int) (sin(2 * M_PI * 220 * $i / $sampleRate) * 600);
            $data .= pack('v', $value & 0xFFFF);
        }

        $header = 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt ';
        $header .= pack('V', 16).pack('v', 1).pack('v', 1).pack('V', $sampleRate);
        $header .= pack('V', $sampleRate * 2).pack('v', 2).pack('v', 16);
        $header .= 'data'.pack('V', strlen($data));

        return $header.$data;
    }

    private function makeCover(string $slug, string $title, int $index): ?string
    {
        $disk = Storage::disk(config('media.public_disk'));
        $path = "covers/{$slug}.svg";

        $palettes = [
            ['#6254D8', '#3B3183'], ['#25845A', '#123F2C'], ['#B7791F', '#6B470F'],
            ['#202033', '#4B4B6A'], ['#8A4B9E', '#40224B'], ['#3C6E9E', '#1D3A55'],
            ['#B0455C', '#5C2030'], ['#4E7A5A', '#26402E'], ['#6C5B3E', '#3A3020'],
            ['#4E4E7A', '#26263F'],
        ];
        [$from, $to] = $palettes[$index % count($palettes)];
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="960" viewBox="0 0 640 960" role="img" aria-label="{$safeTitle}">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$from}"/><stop offset="100%" stop-color="{$to}"/>
    </linearGradient>
  </defs>
  <rect width="640" height="960" fill="url(#g)"/>
  <circle cx="520" cy="180" r="190" fill="#FFFFFF" opacity="0.08"/>
  <circle cx="120" cy="800" r="150" fill="#FFFFFF" opacity="0.06"/>
  <text x="64" y="620" font-family="Georgia, serif" font-size="52" fill="#FFFFFF" opacity="0.95" font-weight="600">
    <tspan x="64" dy="0">{$safeTitle}</tspan>
  </text>
  <text x="64" y="880" font-family="Helvetica, Arial, sans-serif" font-size="22" fill="#FFFFFF" opacity="0.7">Perpustakaan Digital</text>
</svg>
SVG;

        $disk->put($path, $svg);

        return $path;
    }

    private function synopsis(string $title): string
    {
        return '<p><strong>'.$title.'</strong> membawa pembaca ke ruang yang tenang namun penuh pertanyaan: '
            .'tentang tempat yang kita tinggalkan, orang yang kita tunggu, dan hal-hal kecil yang membuat kita bertahan.'
            .'</p><p>Ditulis dengan bahasa yang jernih, setiap bab dapat dibaca dalam sekali duduk atau didengarkan '
            .'saat perjalanan pulang.</p>';
    }

    private function chapterTitle(int $bookIndex, int $chapterNumber): string
    {
        $titles = [
            ['Stasiun yang Sepi', 'Kereta Terakhir', 'Surat yang Tidak Dikirim', 'Pulang di Musim Hujan', 'Jam Enam Pagi', 'Cerita dari Peron'],
            ['Kotak di Loteng', 'Nama yang Terhapus', 'Arsip Kota', 'Kunci Kecil', 'Ruang Tanpa Lampu', 'Berkas Terakhir'],
            ['Peta Pertama', 'Angin Timur', 'Dermaga Kecil', 'Penjaga Mercusuar', 'Pulau yang Bergerak', 'Jalan Pulang'],
            ['Salam dari Kota Lama', 'Gedung Bioskop', 'Kopi di Sudut Jalan', 'Nama-Nama Lama', 'Sepeda Tua', 'Toko Buku Tutup'],
            ['Puisi Tentang Jendela', 'Rumah', 'Cahaya Pagi', 'Suara Hujan', 'Kursi Kosong', 'Doa Kecil'],
            ['Baris Pertama', 'Menunggu Tanpa Buru-Buru', 'Sepuluh Menit Sehari', 'Kerja yang Tenang', 'Istirahat', 'Selesai'],
            ['Bintang Pertama', 'Menghitung Sampai Sepuluh', 'Langit Desa', 'Kawan Baru', 'Malam Panjang', 'Pagi yang Cerah'],
            ['Orbit', 'Sinyal Terakhir', 'Stasiun Luar', 'Kembali ke Bumi', 'Pesan Tertunda', 'Cahaya Merah'],
            ['Berjalan Kaki', 'Catatan Pagi', 'Menulis Ulang', 'Kota dan Ingatan', 'Pulang', 'Ruang Menulis'],
            ['Dermaga Tua', 'Nelayan Terakhir', 'Kabut', 'Peta Hilang', 'Ombak', 'Takdir'],
        ];

        $list = $titles[$bookIndex % count($titles)];

        return 'Bab '.$chapterNumber.': '.$list[($chapterNumber - 1) % count($list)];
    }

    private function prose(string $bookTitle, int $chapterNumber): string
    {
        $paragraphs = [
            'Pagi itu udara masih dingin ketika lampu-lampu jalan mulai berkedip. Di depan gerbang, seorang lelaki menunggu dengan mantel yang sudah terlalu lama dipakai. Ia tidak membawa apa pun kecuali sebuah buku kecil bersampul biru.',
            'Buku itu berisi catatan tentang '.$bookTitle.', ditulis dengan tangan yang gemetar. Ada halaman yang terlipat, ada yang sobek, dan di halaman terakhir tertulis satu kalimat: "Yang pergi selalu meninggalkan jejak."',
            'Ia duduk di bangku kayu, membuka halaman pertama, lalu membaca dengan suara pelan. Beberapa orang berhenti, mendengar sebentar, lalu melanjutkan perjalanan. Tidak ada yang bertanya, tetapi semua orang mendengarkan.',
            'Di babak ini, cerita bergerak pelan. Tidak ada kejadian besar, hanya percakapan pendek dan langkah kaki di atas batu. Justru dari situlah ketegangan tumbuh, seperti air yang perlahan naik di ruang bawah tanah.',
            'Menjelang sore, hujan turun. Titik-titik air memantul di atap seng, membuat suara seperti ketukan jari di meja. Ia menutup buku, menaruhnya di dalam tas, dan berjalan menuju halte.',
            'Malamnya, ia menulis lagi. Kali ini tentang perjalanan yang belum selesai, tentang orang-orang yang menunggu di rumah, dan tentang keberanian kecil yang tidak pernah dicatat siapa pun.',
        ];

        // Slight variation per chapter so chapters are not identical.
        $offset = ($chapterNumber * 2) % count($paragraphs);
        $selected = array_merge(
            array_slice($paragraphs, $offset),
            array_slice($paragraphs, 0, $offset),
        );

        return collect($selected)
            ->map(fn (string $text) => '<p>'.$text.'</p>')
            ->implode('');
    }
}
