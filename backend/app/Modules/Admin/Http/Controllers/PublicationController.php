<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Book::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ContentStatus::values())],
        ]);

        $status = $filters['status'] ?? null;

        return Inertia::render('Admin/Publications/Index', [
            'books' => Book::query()
                ->with('author:id,name')
                ->withCount(['chapters', 'chapters as published_chapters_count' => fn ($q) => $q->where('status', ContentStatus::Published->value)])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
                ->orderByDesc('updated_at')
                ->limit(100)
                ->get(),
            'chapters' => Chapter::query()
                ->with('book:id,title')
                ->whereIn('status', [ContentStatus::InReview->value, ContentStatus::Scheduled->value, ContentStatus::Draft->value])
                ->latest('updated_at')
                ->limit(50)
                ->get(['id', 'book_id', 'chapter_number', 'title', 'status', 'updated_at']),
            'filters' => $filters,
            'statuses' => collect(ContentStatus::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
        ]);
    }

    public function book(Request $request, Book $book)
    {
        $this->authorize('publish', $book);

        $data = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
            'published_at' => ['nullable', 'date', 'after:now'],
        ]);

        $status = ContentStatus::from($data['status']);

        if ($status === ContentStatus::Published && $book->publishedChapters()->count() === 0) {
            return back()->with('error', 'Buku belum punya bab terbit. Terbitkan minimal satu bab dulu.');
        }

        $book->update([
            'status' => $status,
            'published_at' => match ($status) {
                ContentStatus::Scheduled => now()->parse($data['published_at'] ?? 'tomorrow'),
                ContentStatus::Published => $book->published_at ?? now(),
                default => $book->published_at,
            },
        ]);

        AuditLogger::log('publication.book', $book, ['status' => $status->value]);

        return back()->with('success', 'Status publikasi buku diperbarui: '.$status->label().'.');
    }

    public function chapter(Request $request, Chapter $chapter)
    {
        $this->authorize('publish', $chapter);

        $data = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
            'published_at' => ['nullable', 'date'],
        ]);

        $status = ContentStatus::from($data['status']);

        $chapter->update([
            'status' => $status,
            'published_at' => match ($status) {
                ContentStatus::Scheduled => now()->parse($data['published_at'] ?? 'tomorrow'),
                ContentStatus::Published => $chapter->published_at ?? now(),
                default => $chapter->published_at,
            },
        ]);

        AuditLogger::log('publication.chapter', $chapter, [
            'status' => $status->value,
            'book_id' => $chapter->book_id,
        ]);

        return back()->with('success', 'Status bab diperbarui: '.$status->label().'.');
    }
}
