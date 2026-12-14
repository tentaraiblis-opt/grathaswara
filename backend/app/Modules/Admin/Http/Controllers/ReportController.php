<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Book;
use App\Modules\System\Models\AnalyticsEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless($request->user()->hasPermission('reports.view'), 403);

        $days = (int) $request->integer('days', 30);
        $days = max(1, min(90, $days));

        $events = AnalyticsEvent::query()
            ->selectRaw('event_name, count(*) as total')
            ->where('occurred_at', '>=', now()->subDays($days))
            ->groupBy('event_name')
            ->orderByDesc('total')
            ->get();

        $topBooks = Book::query()
            ->withCount(['progressEntries as listeners' => fn ($q) => $q->where('mode', 'listen')])
            ->withCount(['progressEntries as readers' => fn ($q) => $q->where('mode', 'read')])
            ->orderByDesc('popularity')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'popularity']);

        $daily = AnalyticsEvent::query()
            ->selectRaw('date(occurred_at) as day, count(*) as total')
            ->where('occurred_at', '>=', now()->subDays(14))
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        return Inertia::render('Admin/Reports/Index', [
            'events' => $events,
            'topBooks' => $topBooks,
            'daily' => $daily,
            'days' => $days,
        ]);
    }
}
