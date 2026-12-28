<?php

namespace App\Http\Requests\Leases;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmKeyHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // vérifié dans le contrôleur (convention projet)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
