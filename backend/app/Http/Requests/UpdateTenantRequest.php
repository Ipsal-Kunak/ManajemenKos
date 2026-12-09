<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['sometimes', 'string', 'max:255'], 'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($this->tenant->user_id)], 'password' => ['nullable', 'string', 'min:8'], 'identity_number' => ['sometimes', 'string', 'max:50', Rule::unique('tenants', 'identity_number')->ignore($this->tenant)], 'phone' => ['sometimes', 'string', 'max:25'], 'address' => ['nullable', 'string']];
    }
}
