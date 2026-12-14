<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Author;
use App\Modules\System\Services\AuditLogger;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuthorAdminController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Author::class);

        return Inertia::render('Admin/Authors/Index', [
            'authors' => Author::query()->withCount('books')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Author::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $author = Author::query()->create([
            'name' => $data['name'],
            'slug' => Slugger::unique($data['name'], Author::class),
            'bio' => $data['bio'] ?? null,
            'avatar_path' => $request->hasFile('avatar')
                ? $request->file('avatar')->store('avatars', config('media.public_disk'))
                : null,
        ]);

        AuditLogger::log('author.created', $author, ['name' => $author->name]);

        return back()->with('success', 'Penulis ditambahkan.');
    }

    public function update(Request $request, Author $author)
    {
        $this->authorize('update', $author);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'bio' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['name'] !== $author->name) {
            $author->slug = Slugger::unique($data['name'], Author::class, $author->id);
        }

        $author->fill($data)->save();

        AuditLogger::log('author.updated', $author, ['name' => $author->name]);

        return back()->with('success', 'Penulis diperbarui.');
    }

    public function destroy(Author $author)
    {
        $this->authorize('delete', $author);

        $author->delete();

        AuditLogger::log('author.deleted', $author, ['name' => $author->name]);

        return back()->with('success', 'Penulis dihapus.');
    }
}
