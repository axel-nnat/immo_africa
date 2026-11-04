<?php

namespace App\Http\Requests\Partners;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignPartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'partner_id' => ['required', 'integer', 'exists:partners,id'],
            'assignable_type' => ['required', Rule::in(['lease', 'booking', 'dispute'])],
            'assignable_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
