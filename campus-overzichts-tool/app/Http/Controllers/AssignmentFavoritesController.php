<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentFavorite;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentFavoritesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'assignment_id' => ['sometimes', 'integer', 'exists:assignments,id'],
        ]);

        $favorites = AssignmentFavorite::with(['user', 'assignment'])
            ->where($filters)
            ->get();

        return response()->json($favorites);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
        ]);

        $user = User::query()->whereKey($data['user_id'])->firstOrFail();
        $alreadyFavorited = $user->favorites()->whereKey($data['assignment_id'])->exists();
        $user->favorites()->syncWithoutDetaching([$data['assignment_id']]);

        return response()->json($data, $alreadyFavorited ? 200 : 201);
    }

    public function destroy(User $user, Assignment $assignment): JsonResponse
    {
        abort_if($user->favorites()->detach($assignment->id) === 0, 404);

        return response()->json(null, 204);
    }
}
