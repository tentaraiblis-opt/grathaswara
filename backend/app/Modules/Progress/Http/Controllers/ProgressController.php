<?php

namespace App\Modules\Progress\Http\Controllers;

use App\Enums\ProgressMode;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Commerce\Services\EntitlementService;
use App\Modules\Progress\Http\Requests\UpdateProgressRequest;
use App\Modules\Progress\Http\Resources\ProgressResource;
use App\Modules\Progress\Models\UserProgress;
use App\Modules\Progress\Services\ProgressService;
use App\Modules\System\Services\AnalyticsLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProgressController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'mode' => ['nullable', 'in:read,listen'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = UserProgress::query()
            ->where('user_id', $request->user()->id)
            ->with(['book', 'chapter'])
            ->when($filters['book_id'] ?? null, fn ($q, $bookId) => $q->where('book_id', $bookId))
            ->when($filters['mode'] ?? null, fn ($q, $mode) => $q->where('mode', $mode));

        if (isset($filters['book_id'])) {
            return ApiResponse::ok(ProgressResource::collection($query->get()));
        }

        return ApiResponse::paginated(
            ProgressResource::collection($query->latest('updated_at')->paginate($filters['per_page'] ?? 20))
        );
    }

    public function update(UpdateProgressRequest $request, ProgressService $service, AnalyticsLogger $analytics): JsonResponse
    {
        $data = $request->validated();

        $book = Book::query()->findOrFail($data['book_id']);
        $chapter = Chapter::query()->findOrFail($data['chapter_id']);

        if (! app(EntitlementService::class)
            ->canAccessChapter($request->user(), $chapter)) {
            return ApiResponse::error('Bab ini terkunci.', 'CHAPTER_LOCKED', 403);
        }

        $result = $service->save(
            $request->user(),
            $book,
            $chapter,
            ProgressMode::from($data['mode']),
            (int) $data['position_value'],
            (float) $data['progress_percent'],
            $data['device_id'] ?? null,
            isset($data['client_updated_at']) ? Carbon::parse($data['client_updated_at']) : null,
        );

        if ($data['mode'] === ProgressMode::Read->value) {
            $analytics->record('reading_progress', $request->user(), $book, $chapter, [
                'mode' => 'read',
                'percent' => $data['progress_percent'],
                'position' => $data['position_value'],
            ]);

            if ((float) $data['progress_percent'] >= 99) {
                $analytics->record('audio_completed', $request->user(), $book, $chapter, [
                    'mode' => 'read',
                ]);
            }
        }

        return response()->json([
            'data' => (new ProgressResource($result['progress']->load(['book', 'chapter'])))->resolve(),
            'meta' => ['applied' => $result['applied']],
            'message' => $result['applied']
                ? 'Progress disimpan.'
                : 'Progress versi server lebih baru; data server dikembalikan.',
        ]);
    }
}
