<?php

namespace App\Http\Requests\Disputes;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['in_progress', 'resolved', 'escalated'])],
            'resolution_outcome' => ['required_if:status,resolved', Rule::in(['tenant', 'landlord', 'shared'])],
            'retained_amount' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
