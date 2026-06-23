<?php

namespace App\Http\Requests\Api\v1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class PortalCompleteAdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'impression_id' => 'required|string|uuid|exists:ad_impressions,id',
            'seconds_watched' => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'impression_id.required' => 'Impression ID is required',
            'impression_id.uuid' => 'Invalid impression ID format',
            'impression_id.exists' => 'Invalid impression ID',
            'seconds_watched.required' => 'Seconds watched is required',
            'seconds_watched.integer' => 'Seconds watched must be a number',
            'seconds_watched.min' => 'Seconds watched cannot be negative',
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
