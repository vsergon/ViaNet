<?php

namespace App\Http\Requests\Api\v1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class PortalLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'member_number' => 'required|string|max:255',
            'password' => 'required|string|min:8',
            'device_mac' => 'sometimes|string|max:255',
            'device_name' => 'sometimes|string|max:255',
            'ip_address' => 'sometimes|ip',
            'browser' => 'sometimes|string|max:255',
            'operating_system' => 'sometimes|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'member_number.required' => 'Member number is required',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
