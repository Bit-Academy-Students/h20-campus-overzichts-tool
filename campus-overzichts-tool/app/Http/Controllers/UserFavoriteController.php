<?php

// Favoriete assignments van een user (pivot assignment_favorites), zie docs/endpoints.md
namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserFavoriteController extends Controller
{
    // GET /api/users/{user}/favorites - favoriete assignments van een user
    public function index(Request $request, User $user): JsonResponse
    {
        $this->ensureOwnFavorites($request, $user);

        return response()->json($user->favorites()->orderBy('title')->get());
    }

    // POST /api/users/{user}/favorites - assignment als favoriet markeren
    public function store(Request $request, User $user): JsonResponse
    {
        $this->ensureOwnFavorites($request, $user);

        $data = $request->validate([
            'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
        ]);

        // Al favoriet? Dan wordt de dubbele koppeling genegeerd
        $alreadyFavorited = $user->favorites()->whereKey($data['assignment_id'])->exists();
        $user->favorites()->syncWithoutDetaching([$data['assignment_id']]);

        return response()->json($user->favorites()->orderBy('title')->get(), $alreadyFavorited ? 200 : 201);
    }

    // DELETE /api/users/{user}/favorites/{assignment} - favoriet verwijderen
    public function destroy(Request $request, User $user, Assignment $assignment): JsonResponse
    {
        $this->ensureOwnFavorites($request, $user);

        if ($user->favorites()->detach($assignment->id) === 0) {
            abort(404, 'This assignment is not a favorite of this user.');
        }

        return response()->json(null, 204);
    }

    // Favorieten zijn persoonlijk: alleen de user zelf mag ze zien of aanpassen (ook admins niet van anderen)
    private function ensureOwnFavorites(Request $request, User $user): void
    {
        abort_unless($request->user()->is($user), 403, 'You can only manage your own favorites.');
    }
}
