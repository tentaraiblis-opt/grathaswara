<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\System\Models\Setting;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    private const KEYS = ['site_tagline', 'support_email', 'maintenance_notice'];

    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);

        return Inertia::render('Admin/Settings/Index', [
            'settings' => collect(self::KEYS)->mapWithKeys(fn ($key) => [$key => Setting::get($key)]),
            'environment' => [
                'app_name' => config('app.name'),
                'audio_disk' => config('media.audio_disk'),
                'audio_url_ttl_minutes' => config('media.audio_url_ttl_minutes'),
                'entitlement_enforcement' => (bool) config('features.entitlement_enforcement'),
                'frontend_url' => config('app.frontend_url'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);

        $data = $request->validate([
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'support_email' => ['nullable', 'email', 'max:160'],
            'maintenance_notice' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        AuditLogger::log('settings.updated', null, ['keys' => implode(',', array_keys($data))]);

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
