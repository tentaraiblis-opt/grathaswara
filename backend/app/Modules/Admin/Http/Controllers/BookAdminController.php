<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Modules\Admin\Http\Requests\BookRequest;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Genre;
use App\Modules\System\Services\AuditLogger;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Book::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(ContentStatus::values())],
        ]);

        $books = Book::query()
            ->with('author:id,name')
            ->withCount('chapters')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Books/Index', [
            'books' => $books,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Book::class);

        return Inertia::render('Admin/Books/Form', [
            'book' => null,
            'authors' => Author::query()->orderBy('name')->get(['id', 'name']),
            'genres' => Genre::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(BookRequest $request)
    {
        $this->authorize('create', Book::class);
        $data = $request->validated();

        $book = Book::query()->create([
            'author_id' => $data['author_id'],
            'title' => $data['title'],
            'slug' => Slugger::unique($data['title'], Book::class),
            'synopsis' => $data['synopsis'] ?? null,
            'cover_path' => $request->hasFile('cover')
                ? $request->file('cover')->store('covers', config('media.public_disk'))
                : null,
            'language' => $data['language'] ?? 'id',
            'status' => ContentStatus::Draft,
            'age_rating' => $data['age_rating'] ?? 13,
            'is_completed' => (bool) ($data['is_completed'] ?? false),
        ]);

        $book->genres()->sync($data['genres'] ?? []);

        AuditLogger::log('book.created', $book, ['title' => $book->title]);

        return redirect()->route('admin.books.edit', $book)
            ->with('success', 'Buku dibuat. Tambahkan bab, lalu terbitkan.');
    }

    public function edit(Book $book): Response
    {
        $this->authorize('update', $book);

        return Inertia::render('Admin/Books/Form', [
            'book' => $book->load('genres:id'),
            'authors' => Author::query()->orderBy('name')->get(['id', 'name']),
            'genres' => Genre::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(BookRequest $request, Book $book)
    {
        $this->authorize('update', $book);
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            if ($book->cover_path && ! str_starts_with($book->cover_path, 'covers/')) {
                Storage::disk(config('media.public_disk'))->delete($book->cover_path);
            }
            $book->cover_path = $request->file('cover')->store('covers', config('media.public_disk'));
        }

        $book->fill([
            'author_id' => $data['author_id'],
            'title' => $data['title'],
            'synopsis' => $data['synopsis'] ?? null,
            'language' => $data['language'] ?? 'id',
            'age_rating' => $data['age_rating'] ?? 13,
            'is_completed' => (bool) ($data['is_completed'] ?? false),
        ]);

        if ($book->isDirty('title')) {
            $book->slug = Slugger::unique($data['title'], Book::class, $book->id);
        }

        $book->save();
        $book->genres()->sync($data['genres'] ?? []);

        AuditLogger::log('book.updated', $book, ['title' => $book->title]);

        return back()->with('success', 'Buku diperbarui.');
    }

    public function updateStatus(Request $request, Book $book)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(ContentStatus::values())],
            'published_at' => ['nullable', 'date'],
        ]);

        $status = ContentStatus::from($data['status']);

        if (in_array($status, [ContentStatus::Published, ContentStatus::Scheduled], true)) {
            $this->authorize('publish', $book);
        }

        if ($status === ContentStatus::Archived) {
            $this->authorize('archive', $book);
        }

        $book->status = $status;
        $book->published_at = match ($status) {
            ContentStatus::Published => $book->published_at ?? now(),
            ContentStatus::Scheduled => isset($data['published_at']) ? now()->parse($data['published_at']) : now()->addDay(),
            default => $book->published_at,
        };

        if ($status === ContentStatus::Archived) {
            $book->published_at = $book->published_at;
        }

        $book->save();

        AuditLogger::log('book.status_changed', $book, ['status' => $status->value]);

        return back()->with('success', 'Status buku: '.$status->label().'.');
    }

    public function destroy(Book $book)
    {
        $this->authorize('delete', $book);

        $book->delete(); // soft delete keeps ever-published content recoverable

        AuditLogger::log('book.deleted', $book);

        return redirect()->route('admin.books.index')->with('success', 'Buku dipindahkan ke arsip hapus.');
    }
}
