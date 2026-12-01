<?php

namespace App\Http\Controllers;

use App\Models\Conductor;
use App\Http\Requests\StoreConductorRequest;
use App\Http\Requests\UpdateConductorRequest;

class ConductorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreConductorRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Conductor $conductor)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateConductorRequest $request, Conductor $conductor)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Conductor $conductor)
    {
        //
    }
}
