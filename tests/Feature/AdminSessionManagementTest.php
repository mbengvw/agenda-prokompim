<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

function createActiveSession(User $user, string $id, int $minutesAgo = 1, ?string $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36'): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'ip_address' => '10.10.10.10',
        'user_agent' => $userAgent,
        'payload' => base64_encode(serialize([])),
        'last_activity' => now()->subMinutes($minutesAgo)->getTimestamp(),
    ]);
}

test('guests cannot view the session management page', function () {
    $this->get(route('sessions.index'))->assertRedirect(route('login'));
});

test('non admin users cannot view the session management page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('sessions.index'))->assertForbidden();
});

test('admin can see active sessions with device information', function () {
    $user = User::factory()->create(['name' => 'Kabag Protokol']);

    createActiveSession($user, 'active-session');

    $response = $this->actingAs($this->admin)->get(route('sessions.index'));

    $response->assertOk();
    $response->assertSee('Kabag Protokol');
    $response->assertSee('Chrome · Windows');
    $response->assertSee('10.10.10.10');
});

test('expired sessions are not counted as active', function () {
    $user = User::factory()->create(['name' => 'Pengguna Lama']);

    createActiveSession($user, 'expired-session', (int) config('session.lifetime') + 1);

    $response = $this->actingAs($this->admin)->get(route('sessions.index'));

    $response->assertOk();
    $response->assertSee('Pengguna Lama');
    $response->assertSee('Tidak ada sesi aktif saat ini.');
    $response->assertDontSee('Chrome · Windows');
});

test('admin can revoke all sessions and remember token of a user', function () {
    $user = User::factory()->create(['remember_token' => 'remembered-token']);

    createActiveSession($user, 'session-one');
    createActiveSession($user, 'session-two');

    $response = $this->actingAs($this->admin)->delete(route('users.sessions.destroy', $user));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect($user->fresh()->remember_token)->toBeNull();
    $this->assertDatabaseMissing('sessions', ['id' => 'session-one']);
    $this->assertDatabaseMissing('sessions', ['id' => 'session-two']);
});

test('admin can revoke remembered access even without an active session', function () {
    $user = User::factory()->create(['remember_token' => 'remembered-token']);

    $response = $this->actingAs($this->admin)->delete(route('users.sessions.destroy', $user));

    $response->assertRedirect();
    expect($user->fresh()->remember_token)->toBeNull();
});

test('admin cannot revoke their own access', function () {
    createActiveSession($this->admin, 'admin-session');

    $response = $this->actingAs($this->admin)
        ->from(route('sessions.index'))
        ->delete(route('users.sessions.destroy', $this->admin));

    $response->assertRedirect(route('sessions.index'));
    $response->assertSessionHas('error');

    $this->assertDatabaseHas('sessions', ['id' => 'admin-session']);
    expect($this->admin->fresh()->remember_token)->not->toBeNull();
});

test('deactivating a user revokes their sessions and remember token', function () {
    $user = User::factory()->create(['remember_token' => 'remembered-token']);
    createActiveSession($user, 'user-session');

    $this->actingAs($this->admin)->patch(route('users.toggle-status', $user));

    expect($user->fresh()->is_active)->toBeFalse();
    expect($user->fresh()->remember_token)->toBeNull();
    $this->assertDatabaseMissing('sessions', ['id' => 'user-session']);
});
