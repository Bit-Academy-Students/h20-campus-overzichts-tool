<?php

// User Controller tests
// i put the tests in this order
// we got:
// - login
// - store
// - show
// - destroy
// - index
// - update

use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// login tests

test('user can login with correct password', function () {
    $user = User::factory()->create(['email' => 'john.doe@example.com', 'password' => 'secret123']);

    $response = $this->postJson('/login', [
        'email' => 'john.doe@example.com',
        'password' => 'secret123',
    ]);

    $response->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('user cannot login with incorrect password', function () {
    $user = User::factory()->create(['email' => 'john.doe@example.com', 'password' => 'secret123']);

    $response = $this->postJson('/login', [
        'email' => 'john.doe@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertUnprocessable();
    $this->assertGuest();
});

test('user cannot login with non-existent email', function () {
    $response = $this->postJson('/login', [
        'email' => 'non.existent@example.com',
        'password' => 'password123',
    ]);

    $response->assertUnprocessable();
    $this->assertGuest();
});

// ratelimiting test for login route
test('login route is rate limited', function () {
    User::factory()->create(['email' => 'john.doe@example.com', 'password' => 'secret123']);

    foreach (range(1, 5) as $_) {
        $this->postJson('/login', [
            'email' => 'john.doe@example.com',
            'password' => 'wrongpassword',
        ]);
    }

    $response = $this->postJson('/login', [
        'email' => 'john.doe@example.com',
        'password' => 'secret123',
    ]);

    $response->assertTooManyRequests();
});

// store tests

test('user can be created', function () {
    $response = $this->postJson('/api/users', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'password' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJson(['redirect' => route('signupredirect')]);
    $this->assertAuthenticatedAs(User::where('email', 'john.doe@example.com')->firstOrFail());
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

test('admin can update a user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($admin)->putJson("/api/users/{$user->id}", [
        'first_name' => 'Updated',
        'last_name' => 'User',
        'email' => 'updated@example.com',
        'role' => 'municipality',
    ]);
    $user = $user->fresh();

    $response->assertOk();

    $this->assertEquals('Updated', $user->first_name);
    $this->assertEquals('User', $user->last_name);
    $this->assertEquals('updated@example.com', $user->email);
    $this->assertEquals('municipality', $user->role);
});

test('admin can update only certain fields of a user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'pending']);

    $response = $this->actingAs($admin)->patchJson("/api/users/{$user->id}", [
        'first_name' => 'Updated',
        'last_name' => 'User',
        'email' => 'updated@example.com',
    ]);
    $user = $user->fresh();

    $response->assertOk();

    $this->assertEquals('Updated', $user->first_name);
    $this->assertEquals('User', $user->last_name);
    $this->assertEquals('updated@example.com', $user->email);
    $this->assertEquals('pending', $user->role);
});

test('non-admin cannot update a user', function ($role) {
    $user = User::factory()->create(['role' => $role]);
    $otherUser = User::factory()->create();
    $oldEmail = $otherUser->email;
    $response = $this->actingAs($user)->patchJson("/api/users/{$otherUser->id}", [
        'first_name' => 'Updated',
        'last_name' => 'User',
        'email' => 'updated@example.com',
    ]);
    $otherUser = $otherUser->fresh();

    $response->assertForbidden();
    $this->assertNotEquals('Updated', $otherUser->first_name);
    $this->assertNotEquals('User', $otherUser->last_name);
    $this->assertEquals($oldEmail, $otherUser->email);
})->with(['municipality', 'pending']);

test('update rejects taken email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['email' => 'taken@example.com']);
    $otherUser = User::factory()->create(['email' => 'other@example.com']);
    $oldEmail = $otherUser->email;

    $response = $this->actingAs($admin)->patchJson("/api/users/{$otherUser->id}", [
        'email' => 'taken@example.com',
    ]);
    $otherUser = $otherUser->fresh();

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('email');
    $this->assertEquals($oldEmail, $otherUser->email);
});

test('not logged in user cannot update a user', function () {
    $otherUser = User::factory()->create();
    $oldEmail = $otherUser->email;

    $response = $this->patchJson("/api/users/{$otherUser->id}", [
        'first_name' => 'Updated',
        'last_name' => 'User',
        'email' => 'updated@example.com',
    ]);
    $otherUser = $otherUser->fresh();

    $response->assertUnauthorized();
    $this->assertEquals($oldEmail, $otherUser->email);
});