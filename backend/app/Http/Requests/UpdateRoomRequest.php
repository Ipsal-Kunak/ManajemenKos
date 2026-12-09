<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => ['sometimes', 'string', 'max:20', Rule::unique('rooms', 'number')->ignore($this->room)],
            'type' => ['sometimes', 'string', 'max:100'],
            'monthly_price' => ['sometimes', 'numeric', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['available', 'occupied', 'maintenance'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
