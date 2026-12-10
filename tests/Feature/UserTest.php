
<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

test('user dapat dibuat', function () {
    $user = User::factory()->create([
        'name' => 'Neysa',
        'email' => 'neysa@example.com',
    ]);

    expect($user->name)->toBe('Neysa')
        ->and($user->email)->toBe('neysa@example.com');

    $this->assertDatabaseHas('users', [
        'email' => 'neysa@example.com',
    ]);
});

test('user dapat diedit', function () {
    $user = User::factory()->create();

    $user->update([
        'name' => 'Neysa Baru',
        'email' => 'neysabaru@example.com',
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Neysa Baru',
        'email' => 'neysabaru@example.com',
    ]);
});

test('user dapat dihapus', function () {
    $user = User::factory()->create();

    $user->delete();

    $this->assertDatabaseMissing('users', [
        'id' => $user->id,
    ]);
});

test('user memiliki role member secara default', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe('member');
});

test('user dapat memiliki role admin petugas dan member', function () {
    foreach (User::ROLES as $role) {
        $user = User::factory()->create([
            'role' => $role,
        ]);

        expect($user->role)->toBe($role);
    }
});

test('email user tidak boleh duplikat', function () {
    $user = User::factory()->create([
        'email' => 'neysa@example.com',
    ]);

    $validator = Validator::make(
        ['email' => 'neysa@example.com'],
        ['email' => 'required|email|unique:users,email']
    );

    expect($validator->fails())->toBeTrue();
});

test('password user tersimpan dalam bentuk hash', function () {
    $user = User::factory()->create([
        'password' => 'password123',
    ]);

    expect($user->password)
        ->not->toBe('password123');

    expect(Hash::check('password123', $user->password))
        ->toBeTrue();
});
