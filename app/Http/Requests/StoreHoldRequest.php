<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHoldRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id')->where('is_active', 1),
            ],

            'started_at' => [
                'required',
                'date',
                'after:now'
            ],

            'ended_at' => [
                'required',
                'date',
                'after:started_at',
            ],

            'authenticated_user_id' => [
                'required',
                'integer'
            ]
        ];
    }
}
