<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('registers a user and returns a token', function () {
    Notification::fake();

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Sari Wulandari',
        'email' => 'sari@example.test',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'device_name' => 'web',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.user.email', 'sari@example.test')
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'preferences']]]);

    expect(User::query()->where('email', 'sari@example.test')->exists())->toBeTrue();
    Notification::assertSentTo(User::first(), VerifyEmail::class);
});

it('rejects registration with a weak or mismatched password', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'A',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('logs in with valid credentials and refuses invalid ones', function () {
    $user = User::factory()->create(['email' => 'login@example.test', 'password' => 'rahasia123']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.test',
        'password' => 'rahasia123',
    ])->assertOk()->assertJsonStructure(['data' => ['token']]);

    expect($user->tokens()->count())->toBe(1);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.test',
        'password' => 'salah-total',
    ])->assertStatus(422);
});

it('rate limits repeated login attempts', function () {
    User::factory()->create(['email' => 'limit@example.test', 'password' => 'rahasia123']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'limit@example.test',
            'password' => 'salah',
        ])->assertStatus(422);
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => 'limit@example.test',
        'password' => 'salah',
    ])->assertStatus(429);
});

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

it('requires a token for protected endpoints', function () {
    $this->getJson('/api/v1/me')->assertStatus(401)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('verifies an email through the signed url', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('web')->plainTextToken;

    $url = URL::temporarySignedRoute('api.auth.verify', now()->addMinutes(30), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->withToken($token)->getJson($url)->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('resets a password with a valid token', function () {
    $user = User::factory()->create(['email' => 'reset@example.test']);
    $token = Password::broker()->createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@example.test',
        'password' => 'barubaru123',
        'password_confirmation' => 'barubaru123',
    ])->assertOk();

    expect(Hash::check('barubaru123', $user->fresh()->password))->toBeTrue();
});

it('updates reader preferences and profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;

    $this->withToken($token)->putJson('/api/v1/me/preferences', [
        'theme' => 'sepia',
        'font_size' => 21,
        'playback_speed' => 1.5,
    ])->assertOk()
        ->assertJsonPath('data.preferences.theme', 'sepia')
        ->assertJsonPath('data.preferences.font_size', 21);

    $this->withToken($token)->putJson('/api/v1/me', ['name' => 'Nama Baru'])
        ->assertOk()->assertJsonPath('data.name', 'Nama Baru');
});

it('deletes an account and revokes all tokens', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);
    $token = $user->createToken('web')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/v1/me', ['password' => 'rahasia123'])->assertOk();

    expect($user->fresh()->status->value)->toBe('deleted')
        ->and($user->tokens()->count())->toBe(0);
});
