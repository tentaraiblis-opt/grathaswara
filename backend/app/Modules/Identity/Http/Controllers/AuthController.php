<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\User;
use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\System\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'status' => UserStatus::Active,
        ]);

        $user->sendEmailVerificationNotification();

        $token = $user->createToken($this->deviceName($request))->plainTextToken;

        return ApiResponse::created([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('roles.permissions')),
        ], 'Pendaftaran berhasil. Cek email untuk verifikasi.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        /** @var User|null $user */
        $user = User::query()->where('email', mb_strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah.'],
            ]);
        }

        if ($user->status !== UserStatus::Active) {
            throw ValidationException::withMessages([
                'email' => ['Akun ini tidak aktif. Hubungi dukungan.'],
            ]);
        }

        $user->forceFill(['last_active_at' => now()])->save();
        $token = $user->createToken($this->deviceName($request))->plainTextToken;

        return ApiResponse::ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('roles.permissions')),
        ], 'Berhasil masuk.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::ok(null, 'Berhasil keluar.');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        // Always answer the same way: never reveal whether an email exists.
        Password::sendResetLink($request->only('email'));

        return ApiResponse::ok(null, 'Jika email terdaftar, kami mengirim tautan reset kata sandi.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Every device must log in again after a password reset.
                $user->tokens()->delete();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return ApiResponse::error('Tautan reset tidak valid atau kedaluwarsa.', 'INVALID_RESET_TOKEN', 422);
        }

        return ApiResponse::ok(null, 'Kata sandi berhasil diubah.');
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->id !== $id) {
            return ApiResponse::error('Tautan verifikasi bukan untuk akun ini.', 'INVALID_VERIFICATION', 403);
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return ApiResponse::error('Tautan verifikasi tidak valid.', 'INVALID_VERIFICATION', 403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return ApiResponse::ok(['email_verified_at' => $user->email_verified_at?->toIso8601String()], 'Email terverifikasi.');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return ApiResponse::ok(null, 'Email sudah terverifikasi.');
        }

        $user->sendEmailVerificationNotification();

        return ApiResponse::ok(null, 'Tautan verifikasi dikirim ulang.');
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken();

        $sessions = $request->user()->tokens()->latest()->get()->map(fn ($token) => [
            'id' => $token->id,
            'name' => $token->name,
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'created_at' => $token->created_at?->toIso8601String(),
            'is_current' => $current && $current->id === $token->id,
        ]);

        return ApiResponse::ok($sessions);
    }

    public function revokeSession(Request $request, int $session): JsonResponse
    {
        $request->user()->tokens()->whereKey($session)->delete();

        return ApiResponse::ok(null, 'Sesi dicabut.');
    }

    /**
     * Account deletion. Personal content is removed, the account is anonymised
     * and every token is revoked. Audit keeps an anonymous trace only.
     */
    public function destroyAccount(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();

        \DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->bookmarks()->delete();
            $user->progress()->delete();
            $user->library()->delete();
            $user->reviews()->delete();
            $user->comments()->delete();

            $userId = $user->id;
            $user->forceFill([
                'name' => 'Pengguna dihapus',
                'email' => "deleted-user-{$userId}@invalid.local",
                'password' => Hash::make(Str::random(40)),
                'status' => UserStatus::Deleted,
                'preferences' => null,
                'email_verified_at' => null,
            ])->save();
            $user->roles()->detach();

            AuditLogger::log('account.deleted', null, ['user_id' => $userId], null);
        });

        return ApiResponse::ok(null, 'Akun dihapus.');
    }

    private function deviceName(Request $request): string
    {
        $name = $request->input('device_name');

        return is_string($name) && $name !== ''
            ? mb_substr($name, 0, 100)
            : mb_substr((string) ($request->userAgent() ?: 'web'), 0, 100);
    }
}
