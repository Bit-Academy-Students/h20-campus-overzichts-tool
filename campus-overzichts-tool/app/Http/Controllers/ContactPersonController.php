<?php

namespace App\Http\Controllers;

use App\Models\ContactPerson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContactPersonController extends Controller
{
    // display alle contactpersons
    public function index(): JsonResponse
    {
        return response()->json(ContactPerson::all());
    }

    // nieuwe contactperson
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => [
                'nullable', 'required_without:contractor_id',
                'prohibited_with:contractor_id', 'integer', 'exists:clients,id',
            ],
            'contractor_id' => [
                'nullable', 'required_without:client_id',
                'prohibited_with:client_id', 'integer', 'exists:contractors,id',
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:contact_persons,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:contact_persons,phone'],
        ]);

        $contactPerson = ContactPerson::create($data);

        return response()->json($contactPerson, 201);
    }

    // show contactperson
    public function show(ContactPerson $contactPerson): JsonResponse
    {
        return response()->json($contactPerson);
    }

    // edit contactperson
    public function update(Request $request, ContactPerson $contactPerson): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
            'contractor_id' => ['sometimes', 'nullable', 'integer', 'exists:contractors,id'],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('contact_persons', 'email')->ignore($contactPerson->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique('contact_persons', 'phone')->ignore($contactPerson->id)],
        ]);

        $clientId = array_key_exists('client_id', $data) ? $data['client_id'] : $contactPerson->client_id;
        $contractorId = array_key_exists('contractor_id', $data) ? $data['contractor_id'] : $contactPerson->contractor_id;

        if (($clientId === null) === ($contractorId === null)) {
            throw ValidationException::withMessages([
                'client_id' => 'A contact person must belong to exactly one client or contractor.',
            ]);
        }

        $contactPerson->update($data);

        return response()->json($contactPerson);
    }

    // delete contactperson
    public function destroy(ContactPerson $contactPerson): JsonResponse
    {
        $contactPerson->delete();

        return response()->json(null, 204);
    }
}
