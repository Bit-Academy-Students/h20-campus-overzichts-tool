<?php

// User Controller tests

use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// store tests

test('user can be created', function () {
    $response = $this->postJson('/api/users', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'password' => 'password123',
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('users', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
    ]);
});

test('new user has role pending', function () {
    $response = $this->postJson('/api/users', [
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'email' => 'jane.smith@example.com',
        'password' => 'password123',
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('users', [
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'email' => 'jane.smith@example.com',
        'role' => 'pending'
    ]);
});

test('new user is pending even if role is sent', function () {
    $response = $this->postJson('/api/users', [
        'first_name' => 'Alice',
        'last_name' => 'Johnson',
        'email' => 'alice.johnson@example.com',
        'password' => 'password123',
        'role' => 'admin'
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('users', [
        'first_name' => 'Alice',
        'last_name' => 'Johnson',
        'email' => 'alice.johnson@example.com',
        'role' => 'pending'
    ]);
});

test('user cannot be created with invalid data', function () {
    $response = $this->postJson('/api/users', [
        'first_name' => '',
        'last_name' => '',
        'email' => 'invalid-email',
        'password' => 'short',
    ]);

    $response->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'password']);
    $this->assertDatabaseMissing('users', [
        'email' => 'invalid-email'
    ]);
});

test('user cannot be created with duplicate email', function () {
    User::factory()->create([
        'email' => 'existing@example.com'
    ]);

    $response = $this->postJson('/api/users', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'existing@example.com',
        'password' => 'password123',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['email']);
    $this->assertDatabaseCount('users', 1);
});

// show tests

test('admin can view a user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create();

    $response = $this->actingAs($admin)->getJson("/api/users/{$user->id}");
    $response->assertOk();
    $response->assertJsonMissingPath('password');
    $response->assertJson([
        'id' => $user->id,
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
        'role' => $user->role,
    ]);
});

test('non-admin cannot view a user', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/users/{$otherUser->id}");
    $response->assertForbidden();
});

test('not logged in user cannot view a user', function () {
    $user = User::factory()->create();

    $response = $this->getJson("/api/users/{$user->id}");
    $response->assertUnauthorized();
});

test('pending user cannot view a user', function () {
    $pendingUser = User::factory()->create(['role' => 'pending']);
    $otherUser = User::factory()->create();

    $response = $this->actingAs($pendingUser)->getJson("/api/users/{$otherUser->id}");
    $response->assertForbidden();
});

// destroy tests

test('admin can destroy a user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $deleteUser = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($admin)->deleteJson("/api/users/{$deleteUser->id}");
    $response->assertNoContent();
    $this->assertModelMissing($deleteUser);
});

test('municipality cannot destroy a user', function () {
    $municipality = User::factory()->create(['role' => 'municipality']);
    $testUser = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($municipality)->deleteJson("/api/users/{$testUser->id}");
    $response->assertForbidden();
    $this->assertModelExists($testUser);
});

test('pending user cannot destroy a user', function () {
    $pendingUser = User::factory()->create(['role' => 'pending']);
    $testUser = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($pendingUser)->deleteJson("/api/users/{$testUser->id}");
    $response->assertForbidden();
    $this->assertModelExists($testUser);
});

test('not logged in user cannot destroy a user', function () {
    $testUser = User::factory()->create(['role' => 'pending']);

    $response = $this->deleteJson("/api/users/{$testUser->id}");
    $response->assertUnauthorized();
    $this->assertModelExists($testUser);
});

// index tests

test('admin can view all users', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $users = User::factory()->count(3)->create();

    $response = $this->actingAs($admin)->getJson('/api/users');
    $response->assertOk();
    $response->assertJsonFragment(['email' => $users[0]->email]);
    $response->assertJsonCount(4); // 3 created + 1 admin
});

test('non-admin cannot view all users', function ($role) {
    $user = User::factory()->create(['role' => $role]);
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/users');
    $response->assertForbidden();
    $response->assertJsonMissing(['email' => $otherUser->email]);
})->with(['municipality', 'pending']);

test('not logged in user cannot view all users', function () {
    $user = User::factory()->create();

    $response = $this->getJson('/api/users');
    $response->assertUnauthorized();
    $response->assertJsonMissing(['email' => $user->email]);
});

// update tests

//test('admin can update a user', function () {
//    $admin = User::factory()->create(['role' => 'admin']);
//    $user = User::factory()->create(['role' => 'pending']);

//    $response = $this->actingAs($admin)->putJson("/api/users/{$user->id}", [
//        'first_name' => 'Updated',
//        'last_name' => 'User',
//        'email' => 'updated@example.com',
//        'role' => 'municipality'
//    ]);
//    $response->assertOk();
//    $this->assertModelExists($user);
//    $this->assertEquals('Updated', $user->first_name);
//    $this->assertEquals('User', $user->last_name);
//    $this->assertEquals('updated@example.com', $user->email);
//    $this->assertEquals('municipality', $user->role);
//});