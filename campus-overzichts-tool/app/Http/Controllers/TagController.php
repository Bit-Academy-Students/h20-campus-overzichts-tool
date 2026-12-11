<?php

// Tags API, zie docs/endpoints.md
namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    // GET /api/tags - alle tags, op naam gesorteerd
    public function index(): JsonResponse
    {
        return response()->json(Tag::orderBy('name')->get());
    }

    // POST /api/tags - tag aanmaken
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')],
        ]);

        return response()->json(Tag::create($data), 201);
    }

    // GET /api/tags/{id} - één tag
    public function show(Tag $tag): JsonResponse
    {
        return response()->json($tag);
    }

    // PATCH /api/tags/{id} - tag wijzigen
    public function update(Request $request, Tag $tag): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')->ignore($tag->id)],
        ]);

        $tag->update($data);

        return response()->json($tag);
    }

    // DELETE /api/tags/{id} - tag verwijderen
    // koppelingen in assignment_tags, client_tags en contractor_tags gaan mee weg (cascade)
    public function destroy(Tag $tag): JsonResponse
    {
        $tag->delete();

        return response()->json(null, 204);
    }
}
