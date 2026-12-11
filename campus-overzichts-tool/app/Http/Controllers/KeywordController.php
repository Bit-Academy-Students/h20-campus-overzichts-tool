<?php

// Nog niet gebouwd: geen routes en lege methodes, zie docs/endpoints.md

namespace App\Http\Controllers;

use App\Models\Keyword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeywordController extends Controller
{
    // GET /api/keywords - alle keywords, alfabetisch
    public function index(): JsonResponse
    {
        return response()->json(Keyword::orderBy('word')->get());
    }

    // POST /api/keywords - keyword aanmaken
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:50', Rule::unique('keywords', 'word')],
        ]);

        return response()->json(Keyword::create($data), 201);
    }

    // GET /api/keywords/{id} - één keyword
    public function show(Keyword $keyword): JsonResponse
    {
        return response()->json($keyword);
    }

    // PATCH /api/keywords/{id} - keyword wijzigen
    public function update(Request $request, Keyword $keyword): JsonResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:50', Rule::unique('keywords', 'word')->ignore($keyword->id)],
        ]);

        $keyword->update($data);

        return response()->json($keyword);
    }

    // DELETE /api/keywords/{id} - keyword verwijderen
    public function destroy(Keyword $keyword): JsonResponse
    {
        $keyword->delete();

        return response()->json(null, 204);
    }
}
