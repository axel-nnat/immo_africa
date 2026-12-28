<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:191'],
            'email' => [
                'sometimes', 'nullable', 'email',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Numéro WhatsApp (Tome II 1.6), distinct du téléphone de
            // connexion — voir docs/decisions/0009.
            'whatsapp_number' => ['sometimes', 'nullable', 'string', 'regex:/^\+237[0-9]{9}$/'],
        ];
    }
}
