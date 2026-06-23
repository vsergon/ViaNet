<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * List members
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Member::class);

        $members = Member::query()
            ->when($request->search, fn ($query, $search) => $query
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('member_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            )
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->member_type, fn ($query, $type) => $query->where('member_type', $type))
            ->paginate($request->per_page ?? 15);

        return response()->json($members);
    }

    /**
     * Get member details
     */
    public function show(Request $request, string $id)
    {
        $member = Member::findOrFail($id);

        $this->authorize('view', $member);

        return response()->json($member);
    }

    /**
     * Create member
     */
    public function store(Request $request)
    {
        $this->authorize('create', Member::class);

        $validated = $request->validate([
            'member_number' => 'required|string|max:100',
            'full_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'member_type' => 'nullable|in:standard,premium,vip,staff,temporary',
            'status' => 'required|in:active,inactive,suspended',
            'member_group_id' => 'nullable|exists:member_groups,id',
        ]);

        $member = Member::create($validated);

        return response()->json($member, 201);
    }

    /**
     * Update member
     */
    public function update(Request $request, string $id)
    {
        $member = Member::findOrFail($id);

        $this->authorize('update', $member);

        $validated = $request->validate([
            'full_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'phone' => 'sometimes|string|max:50',
            'password' => 'sometimes|string|min:6',
            'member_type' => 'sometimes|in:standard,premium,vip,staff,temporary',
            'status' => 'sometimes|in:active,inactive,suspended',
            'member_group_id' => 'nullable|exists:member_groups,id',
        ]);

        $member->update($validated);

        return response()->json($member);
    }

    /**
     * Delete member
     */
    public function destroy(Request $request, string $id)
    {
        $member = Member::findOrFail($id);

        $this->authorize('delete', $member);

        $member->delete();

        return response()->json(null, 204);
    }
}
