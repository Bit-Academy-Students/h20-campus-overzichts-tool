<?php

// User Controller tests

use App\Models\User;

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

// login tests


