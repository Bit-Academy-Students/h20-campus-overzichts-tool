<?php

namespace App\Http\Controllers;

use App\Models\Assignment_Favorites;
use Illuminate\Http\Request;

class AssignmentFavoritesController extends Controller
{
    //laat alle favorites zien
    public function index()
    {
        return response()->json(Client::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['integer', 'required', 'max:20'],
            'assignment_id' => ['integer', 'required', 'max:20'],
        ]);

        $favorite = Favorite::create($data);

        return response()->json($favorite, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Assignment_Favorites $assignment_Favorites)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Assignment_Favorites $assignment_Favorites)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Assignment_Favorites $assignment_Favorites)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Assignment_Favorites $assignment_Favorites)
    {
        //
    }
}
