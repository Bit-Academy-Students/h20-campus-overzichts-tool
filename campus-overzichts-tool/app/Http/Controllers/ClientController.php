<?php

// Clients API, zie docs/endpoints.md

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    // GET /api/clients - lijst van alle clients
    public function index()
    {
        return response()->json(Client::all());
    }

    // POST /api/clients - nieuwe client aanmaken
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:clients,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:clients,phone'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $client = Client::create($data);

        return response()->json($client, 201);
    }

    // GET /api/clients/{id} - één client
    public function show(Client $client): JsonResponse
    {
        return response()->json($client);
    }

    // PUT/PATCH /api/clients/{id} - client wijzigen
    public function update(Request $request, Client $client): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'website' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('clients', 'email')->ignore($client->id)],
            'phone' => ['sometimes', 'string', 'nullable', 'max:30', Rule::unique('clients', 'phone')->ignore($client->id)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $client->update($data);

        return response()->json($client);
    }

    // DELETE /api/clients/{id} - client verwijderen
    public function destroy(Client $client): JsonResponse
    {
        $client->delete();

        return response()->json(null, 204);
    }
}
