<?php

// Assignment claim controller tests
// volgorde:
// - toegang
// - index
// - store / claimen (+ niet dubbel claimen, validatie)
// - show
// - update / toewijzen
// - destroy / intrekken

use App\Models\Assignment;
use App\Models\AssignmentClaim;
use App\Models\Contractor;
use App\Models\User;

use function Pest\Laravel\assertModelMissing;

// toegang tests

test('not logged in user cannot view claims', function () {
    $response = $this->getJson('/api/assignment-claims');

    $response->assertUnauthorized();
});

test('pending user cannot claim an assignment', function () {
    $user = User::factory()->create(['role' => 'pending']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('assignment_claims', 0);
});

// index tests

test('municipality can view a list of claims', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    AssignmentClaim::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson('/api/assignment-claims');

    $response->assertOk();
    $response->assertJsonCount(3, 'data');
});

test('claims can be filtered by user', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    AssignmentClaim::factory()->create(['user_id' => $user->id]);
    AssignmentClaim::factory()->count(2)->create();

    $response = $this->actingAs($user)->getJson("/api/assignment-claims?user_id={$user->id}");

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.user_id', $user->id);
});

test('claims can be filtered by status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    AssignmentClaim::factory()->create();
    AssignmentClaim::factory()->assigned()->create();

    $response = $this->actingAs($user)->getJson('/api/assignment-claims?status=assigned');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.status', 'assigned');
});

// store tests (claimen)

test('user can claim an assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('assignment.id', $assignment->id);
    $response->assertJsonPath('user.id', $user->id);
    $this->assertDatabaseHas('assignment_claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
        'status' => 'claimed',
    ]);
});

test('claiming does not change the assignment status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['status' => 'accepted']);

    $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
    ])->assertCreated();

    expect($assignment->refresh()->status)->toBe('accepted');
});

test('assignment cannot be claimed twice', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    AssignmentClaim::factory()->create(['assignment_id' => $assignment->id]);

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
    ]);

    $response->assertJsonValidationErrors(['assignment_id' => 'This assignment has already been claimed.']);
    $this->assertDatabaseCount('assignment_claims', 1);
});

test('claim with status assigned also assigns the assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['status' => 'accepted']);
    $contractor = Contractor::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
        'contractor_id' => $contractor->id,
        'status' => 'assigned',
    ]);

    $response->assertCreated();
    expect($response->json('assigned_at'))->not->toBeNull();
    expect($assignment->refresh()->status)->toBe('assigned');
});

test('claim with status assigned requires a contractor', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
        'status' => 'assigned',
    ]);

    $response->assertJsonValidationErrors('contractor_id');
    $this->assertDatabaseCount('assignment_claims', 0);
});

test('claim requires an assignment and a user', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', []);

    $response->assertJsonValidationErrors(['assignment_id', 'user_id']);
});

test('cannot claim a non-existing assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => 999,
        'user_id' => $user->id,
    ]);

    $response->assertJsonValidationErrors('assignment_id');
});

test('claim cannot have an invalid status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
        'status' => 'banaan',
    ]);

    $response->assertJsonValidationErrors('status');
});

// show tests

test('municipality can view a claim', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/assignment-claims/{$claim->id}");

    $response->assertOk();
    $response->assertJson([
        'id' => $claim->id,
        'assignment_id' => $claim->assignment_id,
        'user_id' => $claim->user_id,
        'status' => 'claimed',
    ]);
});

test('viewing a non-existing claim returns 404', function () {
    $user = User::factory()->create(['role' => 'municipality']);

    $response = $this->actingAs($user)->getJson('/api/assignment-claims/999');

    $response->assertNotFound();
});

// update tests (toewijzen)

test('claim can be assigned to a contractor', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->create();
    $contractor = Contractor::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/assignment-claims/{$claim->id}", [
        'contractor_id' => $contractor->id,
        'status' => 'assigned',
    ]);

    $response->assertOk();
    $claim->refresh();
    expect($claim->status)->toBe('assigned')
        ->and($claim->contractor_id)->toBe($contractor->id)
        ->and($claim->assigned_at)->not->toBeNull()
        ->and($claim->assignment->status)->toBe('assigned');
});

test('claim cannot be assigned without a contractor', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/assignment-claims/{$claim->id}", [
        'status' => 'assigned',
    ]);

    $response->assertJsonValidationErrors('contractor_id');
    expect($claim->refresh()->status)->toBe('claimed');
});

test('assigned_at is not overwritten when claim is completed', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->assigned()->create();
    $assignedAt = $claim->refresh()->assigned_at;

    $response = $this->actingAs($user)->patchJson("/api/assignment-claims/{$claim->id}", [
        'status' => 'completed',
    ]);

    $response->assertOk();
    expect($claim->refresh()->assigned_at->equalTo($assignedAt))->toBeTrue();
});

test('claim cannot be updated with an invalid status', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->create();

    $response = $this->actingAs($user)->patchJson("/api/assignment-claims/{$claim->id}", [
        'status' => 'banaan',
    ]);

    $response->assertJsonValidationErrors('status');
});

// destroy tests (intrekken)

test('claim can be withdrawn', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $claim = AssignmentClaim::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/assignment-claims/{$claim->id}");

    $response->assertNoContent();
    assertModelMissing($claim);
});

test('withdrawing an assigned claim sets the assignment back to accepted', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['status' => 'assigned']);
    $claim = AssignmentClaim::factory()->assigned()->create(['assignment_id' => $assignment->id]);

    $response = $this->actingAs($user)->deleteJson("/api/assignment-claims/{$claim->id}");

    $response->assertNoContent();
    expect($assignment->refresh()->status)->toBe('accepted');
});

test('withdrawing a claim does not change a non-assigned assignment', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create(['status' => 'in_review']);
    $claim = AssignmentClaim::factory()->create(['assignment_id' => $assignment->id]);

    $this->actingAs($user)->deleteJson("/api/assignment-claims/{$claim->id}")->assertNoContent();

    expect($assignment->refresh()->status)->toBe('in_review');
});

test('assignment can be claimed again after the claim is withdrawn', function () {
    $user = User::factory()->create(['role' => 'municipality']);
    $assignment = Assignment::factory()->create();
    $claim = AssignmentClaim::factory()->create(['assignment_id' => $assignment->id]);

    $this->actingAs($user)->deleteJson("/api/assignment-claims/{$claim->id}")->assertNoContent();

    $response = $this->actingAs($user)->postJson('/api/assignment-claims', [
        'assignment_id' => $assignment->id,
        'user_id' => $user->id,
    ]);

    $response->assertCreated();
});
