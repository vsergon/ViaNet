<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    /**
     * Get organization details
     */
    public function show(Request $request, string $id)
    {
        $organization = Organization::findOrFail($id);

        $this->authorize('view', $organization);

        return response()->json($organization);
    }

    /**
     * Update organization
     */
    public function update(Request $request, string $id)
    {
        $organization = Organization::findOrFail($id);

        $this->authorize('update', $organization);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'phone' => 'sometimes|string|max:50',
            'website' => 'sometimes|url|max:255',
            'status' => 'sometimes|in:active,inactive,suspended',
        ]);

        $organization->update($validated);

        return response()->json($organization);
    }
}
