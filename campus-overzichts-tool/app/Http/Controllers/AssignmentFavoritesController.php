<?php

namespace App\Http\Controllers;

use App\Models\AssignmentFavorite;
use Illuminate\Http\Request;

class AssignmentFavoritesController extends Controller
{
    //laat alle favorites zien
    public function index()
    {
        return response()->json(AssignmentFavorite::all());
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

        $favorite = AssignmentFavorite::create($data);

        return response()->json($favorite, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(AssignmentFavorite $assignmentFavorite)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AssignmentFavorite $assignmentFavorite)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AssignmentFavorite $assignmentFavorite)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AssignmentFavorite $assignmentFavorite)
    {
        //
    }
}
