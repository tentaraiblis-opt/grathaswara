<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleAdminController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);

        return Inertia::render('Admin/Roles/Index', [
            'roles' => Role::query()
                ->with('permissions:id,name')
                ->withCount('users')
                ->orderBy('name')
                ->get(),
            'permissions' => Permission::query()->orderBy('group')->orderBy('name')->get(['id', 'name', 'label', 'group']),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);

        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ]);

        // Super Admin always keeps every permission: no lock-out possible.
        if ($role->name === 'super_admin' && count($data['permissions']) !== Permission::query()->count()) {
            return back()->with('error', 'Permission Super Admin tidak dapat dikurangi.');
        }

        $role->permissions()->sync(
            Permission::query()->whereIn('name', $data['permissions'])->pluck('id')
        );

        AuditLogger::log('role.permissions_updated', $role, [
            'permissions' => implode(',', $data['permissions']),
        ]);

        return back()->with('success', 'Permission role diperbarui.');
    }
}
