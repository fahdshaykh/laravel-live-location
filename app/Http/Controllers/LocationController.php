<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        return view('location.index');
    }

    public function update(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        // Here you can save the location data to the database or perform any other necessary actions
        $userId = session()->getId();

        broadcast(new \App\Events\LocationUpdated(
            $userId, 
            $request['latitude'], 
            $request['longitude'])
        )->toOthers();

        return response()->json(['message' => 'Location saved successfully']);
    }
}
