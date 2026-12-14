<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Models\Role;
use App\Modules\System\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::query()
            ->with('roles:id,name,label')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'label']),
            'filters' => $filters,
            'statuses' => collect(UserStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);
        $this->authorize('assignRoles', User::class);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(UserStatus::values())],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::in(RoleName::values())],
        ]);

        if (isset($data['status'])) {
            $user->status = UserStatus::from($data['status']);
            if ($user->status !== UserStatus::Active) {
                $user->tokens()->delete();
            }
        }

        $user->save();

        if (isset($data['roles'])) {
            $roleIds = Role::query()->whereIn('name', $data['roles'])->pluck('id');
            $user->roles()->sync($roleIds);
        }

        AuditLogger::log('user.updated', $user, [
            'status' => $user->status->value,
            'roles' => implode(',', $user->roles()->pluck('name')->all()),
        ]);

        return back()->with('success', 'Pengguna diperbarui.');
    }
}
