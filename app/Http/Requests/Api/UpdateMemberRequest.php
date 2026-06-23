<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->can('manage_members');
    }

    public function rules(): array
    {
        return [
            'full_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
            'phone' => 'sometimes|string|max:50',
            'password' => 'sometimes|string|min:6',
            'member_type' => 'sometimes|in:standard,premium,vip,staff,temporary',
            'status' => 'sometimes|in:active,inactive,suspended',
            'member_group_id' => 'nullable|exists:member_groups,id,organization_id,'.auth()->user()->organization_id,
        ];
    }
}
