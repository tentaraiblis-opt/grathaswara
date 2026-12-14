<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\UpdatePreferencesRequest;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::ok(new UserResource($request->user()->load('roles.permissions')));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (isset($data['email']) && mb_strtolower($data['email']) !== $user->email) {
            $user->email = mb_strtolower($data['email']);
            $user->email_verified_at = null;
            $user->save();
            $user->sendEmailVerificationNotification();
        }

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['password'])) {
            $user->password = Hash::make($data['password']);
            // Keep the current device logged in; drop the others.
            $current = $request->user()->currentAccessToken();
            $user->tokens()->whereKeyNot($current?->id ?? 0)->delete();
        }

        $user->save();

        return ApiResponse::ok(new UserResource($user->load('roles.permissions')), 'Profil diperbarui.');
    }

    public function updatePreferences(UpdatePreferencesRequest $request): JsonResponse
    {
        $user = $request->user();
        $preferences = array_merge($user->readerPreferences(), $request->validated());
        $user->preferences = $preferences;
        $user->save();

        return ApiResponse::ok(['preferences' => $user->readerPreferences()], 'Preferensi disimpan.');
    }
}
