<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['room_id' => ['required', 'integer', 'exists:rooms,id'], 'tenant_id' => ['required', 'integer', 'exists:tenants,id'], 'check_in_date' => ['required', 'date']];
    }
}
