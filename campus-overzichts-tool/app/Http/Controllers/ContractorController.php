<?php

// Contractors API, zie docs/endpoints.md

namespace App\Http\Controllers;

use App\Models\Contractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContractorController extends Controller
{
    // GET /api/contractors - lijst van alle contractors
    public function index()
    {
        return response()->json(Contractor::all());
    }

    // POST /api/contractors - nieuwe contractor aanmaken
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:contractors,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:contractors,phone'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $contractor = Contractor::create($data);

        return response()->json($contractor, 201);
    }

    // GET /api/contractors/{id} - één contractor
    public function show(Contractor $contractor): JsonResponse
    {
        return response()->json($contractor);
    }

    // PUT/PATCH /api/contractors/{id} - contractor wijzigen
    public function update(Request $request, Contractor $contractor): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'website' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('contractors', 'email')->ignore($contractor->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('contractors', 'phone')->ignore($contractor->id)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $contractor->update($data);

        return response()->json($contractor);
    }

    // DELETE /api/contractors/{id} - contractor verwijderen
    public function destroy(Contractor $contractor)
    {
        $contractor->delete();

        return response()->json(null, 204);
    }
}
