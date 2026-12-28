<?php

namespace App\Http\Requests\Applications;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'documents.id_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'documents.income_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            // Obligatoire depuis l'étranger (Tome II, tableau 3.4) : sans garant,
            // le dossier resterait bloqué en vérification interne.
            'guarantor_info' => [Rule::requiredIf($this->boolean('is_diaspora')), 'nullable', 'array'],
            'guarantor_info.full_name' => ['required_with:guarantor_info', 'string', 'max:255'],
            'guarantor_info.phone' => ['required_with:guarantor_info', 'string', 'max:30'],
            'guarantor_info.relationship' => ['nullable', 'string', 'max:255'],
            'guarantor_info.cni_number' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $file = 'Chaque pièce doit être une photo JPG ou PNG, ou un PDF, de 8 Mo au maximum.';

        return [
            'desired_start_date.after_or_equal' => "La date d'entrée ne peut pas être passée.",
            'documents.*.required' => "La pièce d'identité et le justificatif de revenus sont obligatoires.",
            'documents.*.file' => $file,
            'documents.*.mimes' => $file,
            'documents.*.max' => $file,
            'documents.*.uploaded' => $file,
            'guarantor_info.required' => "Un garant est obligatoire pour un dossier déposé depuis l'étranger.",
            'guarantor_info.full_name.required_with' => 'Le nom du garant est obligatoire.',
            'guarantor_info.phone.required_with' => 'Le téléphone du garant est obligatoire.',
        ];
    }
}
