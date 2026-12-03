<?php

// Tags van een client (pivot client_tags), zie docs/endpoints.md

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientTagController extends Controller
{
    // POST /api/client-tags - tag koppelen aan een client
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'tag_id' => ['required', 'integer', 'exists:tags,id'],
        ]);

        $client = Client::findOrFail($data['client_id']);
        $client->tags()->syncWithoutDetaching([$data['tag_id']]);

        return response()->json($data, 201);
    }
}
