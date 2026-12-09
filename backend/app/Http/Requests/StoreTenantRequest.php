<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'string', 'min:8'], 'identity_number' => ['required', 'string', 'max:50', 'unique:tenants,identity_number'], 'phone' => ['required', 'string', 'max:25'], 'address' => ['nullable', 'string']];
    }
}
