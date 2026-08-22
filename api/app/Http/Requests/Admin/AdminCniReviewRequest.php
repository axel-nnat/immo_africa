<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminCniReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Doublon volontaire avec le Gate 'access-admin' posé sur la route
        // (défense en profondeur) — voir routes/api.php.
        return $this->user() !== null && $this->user()->can('access-admin');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'approve' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
