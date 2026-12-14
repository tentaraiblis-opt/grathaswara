<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\System\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);

        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'actor_id' => ['nullable', 'integer'],
        ]);

        return Inertia::render('Admin/Audit/Index', [
            'logs' => AuditLog::query()
                ->with('actor:id,name')
                ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', 'like', "%{$action}%"))
                ->when($filters['actor_id'] ?? null, fn ($q, $id) => $q->where('actor_id', $id))
                ->latest('created_at')
                ->paginate(30)
                ->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
