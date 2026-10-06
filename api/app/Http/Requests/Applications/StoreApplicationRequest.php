<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gate vérifiée manuellement dans le contrôleur (convention projet)
    }

    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'is_diaspora' => ['required', 'boolean'],
            'desired_start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'lease_duration_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'security_deposit_months' => ['nullable', 'numeric', 'min:1', 'max:2'],
            'documents' => ['required', 'array'],
            'documents.id_document' => ['required', 'string'],
            'documents.income_proof' => ['required', 'string'],
            'guarantor_info' => ['nullable', 'array'],
            'guarantor_info.full_name' => ['required_with:guarantor_info', 'string'],
            'guarantor_info.phone' => ['required_with:guarantor_info', 'string'],
            'guarantor_info.relationship' => ['nullable', 'string'],
            'guarantor_info.cni_number' => ['nullable', 'string'],
        ];
    }
}
