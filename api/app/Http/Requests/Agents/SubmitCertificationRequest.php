<?php

namespace App\Http\Requests\Agents;

use Illuminate\Foundation\Http\FormRequest;

class SubmitCertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'agent';
    }

    public function rules(): array
    {
        return [
            'professional_card' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'identity_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'accreditation' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
