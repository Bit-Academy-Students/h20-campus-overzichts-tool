<?php

// Sources API, zie docs/endpoints.md
namespace App\Http\Controllers;

use App\Models\Source;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SourceController extends Controller
{
    // GET /api/sources - alle sources, optioneel filteren op ?active=1 of ?active=0
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'active' => ['sometimes', 'boolean'],
        ]);

        $query = Source::orderBy('name');

        if (isset($filters['active'])) {
            $query->where('active', $request->boolean('active'));
        }

        return response()->json($query->get());
    }

    // POST /api/sources - source aanmaken (active staat standaard aan)
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url', 'max:500', Rule::unique('sources', 'url')],
            'active' => ['sometimes', 'boolean'],
        ]);

        $source = Source::create($data + ['active' => true]);

        return response()->json($source, 201);
    }

    // GET /api/sources/{id} - één source
    public function show(Source $source): JsonResponse
    {
        return response()->json($source);
    }

    // PATCH /api/sources/{id} - source wijzigen of (de)activeren
    public function update(Request $request, Source $source): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'url' => ['sometimes', 'url', 'max:500', Rule::unique('sources', 'url')->ignore($source->id)],
            'active' => ['sometimes', 'boolean'],
        ]);

        $source->update($data);

        return response()->json($source);
    }

    // DELETE /api/sources/{id} - source verwijderen
    public function destroy(Source $source): JsonResponse
    {
        $source->delete();

        return response()->json(null, 204);
    }
}
