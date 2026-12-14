<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\AudioStatus;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Chapter;
use App\Modules\Catalog\Models\ChapterAudio;
use App\Modules\System\Models\AnalyticsEvent;
use App\Modules\System\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $stats = [
            'published_books' => Book::query()->where('status', ContentStatus::Published->value)->count(),
            'published_chapters' => Chapter::query()->where('status', ContentStatus::Published->value)->count(),
            'draft_books' => Book::query()->where('status', '!=', ContentStatus::Published->value)->count(),
            'chapters_without_audio' => Chapter::query()
                ->where('status', ContentStatus::Published->value)
                ->whereDoesntHave('audio', fn ($q) => $q->where('status', AudioStatus::Ready->value))
                ->count(),
            'audio_failed' => ChapterAudio::query()->where('status', AudioStatus::Failed->value)->count(),
            'active_users' => User::query()->where('last_active_at', '>=', now()->subDays(30))->count(),
            'total_users' => User::query()->count(),
        ];

        $topBooks = Book::query()
            ->orderByDesc('popularity')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'popularity', 'status']);

        $topChapters = AnalyticsEvent::query()
            ->selectRaw('chapter_id, count(*) as opens')
            ->where('event_name', 'chapter_open')
            ->whereNotNull('chapter_id')
            ->groupBy('chapter_id')
            ->orderByDesc('opens')
            ->limit(5)
            ->with('chapter:id,title,book_id')
            ->get();

        $recentActivity = AuditLog::query()
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(10)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'topBooks' => $topBooks,
            'topChapters' => $topChapters,
            'recentActivity' => $recentActivity,
        ]);
    }
}
