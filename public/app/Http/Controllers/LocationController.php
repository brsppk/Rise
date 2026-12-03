<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LocationController extends Controller
{
    public function index()
    {
        return view('content.apps.app-settings-location');
    }

    public function getLocations()
    {
        $locations = Location::with('parent')->orderBy('type')->orderBy('name')->get();

        $data = $locations->map(function($location, $index) {
            $district = '';
            $tehsil = '';
            $uc = '';
            $village = '';

            if ($location->type == 1) {
                // District
                $district = $location->name;
            }
            elseif ($location->type == 2) {
                // Tehsil
                $tehsil = $location->name;
                $district = $location->parent ? $location->parent->name : '';
            }
            elseif ($location->type == 3) {
                // UC
                $uc = $location->name;
                $tehsil = $location->parent ? $location->parent->name : '';
                $district = $location->parent && $location->parent->parent ? $location->parent->parent->name : '';
            }
            elseif ($location->type == 4) {
                // Village
                $village = $location->name;
                $uc = $location->parent ? $location->parent->name : '';
                $tehsil = $location->parent && $location->parent->parent ? $location->parent->parent->name : '';
                $district = $location->parent && $location->parent->parent && $location->parent->parent->parent ? $location->parent->parent->parent->name : '';
            }

            return [
                'id' => $location->id,
                'district' => $district,
                'tehsil' => $tehsil,
                'uc' => $uc,
                'village' => $village,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'district' => 'nullable|string|max:255',
            'tehsil' => 'nullable|string|max:255',
            'uc' => 'nullable|string|max:255',
            'village' => 'nullable|string|max:255',
            'type' => 'required|in:1,2,3,4',
            'parent_id' => 'nullable|exists:locations,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $name = '';
        $parentId = null;

        if ($request->type == 1) {
            $name = $request->district;
            $parentId = null;
        } elseif ($request->type == 2) {
            $name = $request->tehsil;
            $parentId = $request->parent_id;
        } elseif ($request->type == 3) {
            $name = $request->uc;
            $parentId = $request->parent_id;
        } elseif ($request->type == 4) {
            $name = $request->village;
            $parentId = $request->parent_id;
        }

        $location = Location::create([
            'name' => $name,
            'type' => $request->type,
            'parent_id' => $parentId
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully',
            'location' => $location
        ]);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'district' => 'nullable|string|max:255',
            'tehsil' => 'nullable|string|max:255',
            'uc' => 'nullable|string|max:255',
            'village' => 'nullable|string|max:255',
            'type' => 'required|in:1,2,3,4',
            'parent_id' => 'nullable|exists:locations,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $location = Location::findOrFail($id);

        $name = '';
        $parentId = null;

        if ($request->type == 1) {
            $name = $request->district;
            $parentId = null;
        } elseif ($request->type == 2) {
            $name = $request->tehsil;
            $parentId = $request->parent_id;
        } elseif ($request->type == 3) {
            $name = $request->uc;
            $parentId = $request->parent_id;
        } elseif ($request->type == 4) {
            $name = $request->village;
            $parentId = $request->parent_id;
        }

        $location->name = $name;
        $location->type = $request->type;
        $location->parent_id = $parentId;
        $location->save();

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully'
        ]);
    }

    public function destroy($id)
    {
        $location = Location::findOrFail($id);

        // Check if has children
        if ($location->children()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete location because it has child locations'
            ], 422);
        }

        $location->delete();

        return response()->json([
            'success' => true,
            'message' => 'Location deleted successfully'
        ]);
    }
}
