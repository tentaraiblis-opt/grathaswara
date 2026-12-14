<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Genre;
use App\Modules\System\Services\AuditLogger;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GenreAdminController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Genre::class);

        return Inertia::render('Admin/Genres/Index', [
            'genres' => Genre::query()->withCount('books')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Genre::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', 'unique:genres,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $genre = Genre::query()->create([
            'name' => $data['name'],
            'slug' => Slugger::unique($data['name'], Genre::class),
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        AuditLogger::log('genre.created', $genre, ['name' => $genre->name]);

        return back()->with('success', 'Genre ditambahkan.');
    }

    public function update(Request $request, Genre $genre)
    {
        $this->authorize('update', $genre);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', 'unique:genres,name,'.$genre->id],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        if ($data['name'] !== $genre->name) {
            $genre->slug = Slugger::unique($data['name'], Genre::class, $genre->id);
        }

        $genre->fill($data)->save();

        AuditLogger::log('genre.updated', $genre, ['name' => $genre->name]);

        return back()->with('success', 'Genre diperbarui.');
    }

    public function destroy(Genre $genre)
    {
        $this->authorize('delete', $genre);

        $genre->delete();

        AuditLogger::log('genre.deleted', $genre, ['name' => $genre->name]);

        return back()->with('success', 'Genre dihapus.');
    }
}
