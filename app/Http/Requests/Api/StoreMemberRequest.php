<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->can('manage_members');
    }

    public function rules(): array
    {
        return [
            'member_number' => 'required|string|max:100|unique:members,member_number,NULL,id,organization_id,'.auth()->user()->organization_id,
            'full_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'member_type' => 'nullable|in:standard,premium,vip,staff,temporary',
            'status' => 'required|in:active,inactive,suspended',
            'member_group_id' => 'nullable|exists:member_groups,id,organization_id,'.auth()->user()->organization_id,
        ];
    }
}
