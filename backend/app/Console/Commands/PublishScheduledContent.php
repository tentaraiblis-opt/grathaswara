<?php

namespace App\Console\Commands;

use App\Enums\ContentStatus;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Console\Command;

/**
 * Flips scheduled books and chapters to published when their time has come.
 * Runs from the scheduler every minute in every environment.
 */
class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Terbitkan buku dan bab terjadwal yang sudah waktunya tayang';

    public function handle(): int
    {
        $books = Book::query()
            ->where('status', ContentStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get();

        foreach ($books as $book) {
            $book->update(['status' => ContentStatus::Published]);
            AuditLogger::log('publication.scheduled_book', $book, ['published_at' => (string) $book->published_at]);
            $this->info("Buku terbit: {$book->title}");
        }

        $chapters = Chapter::query()
            ->where('status', ContentStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get();

        foreach ($chapters as $chapter) {
            $chapter->update(['status' => ContentStatus::Published]);
            AuditLogger::log('publication.scheduled_chapter', $chapter, [
                'published_at' => (string) $chapter->published_at,
                'book_id' => $chapter->book_id,
            ]);
            $this->info("Bab terbit: {$chapter->title}");
        }

        $this->info('Selesai: '.$books->count().' buku, '.$chapters->count().' bab.');

        return self::SUCCESS;
    }
}
