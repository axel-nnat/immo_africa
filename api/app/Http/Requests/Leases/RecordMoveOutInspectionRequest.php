<?php

namespace App\Http\Requests\Leases;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordMoveOutInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gate vérifiée manuellement dans le contrôleur (convention projet)
    }

    public function rules(): array
    {
        return [
            // Photos envoyées depuis le site ; facultatives pour modifier une proposition déjà documentée.
            'uploads' => ['nullable', 'array', 'max:8'],
            'uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'photos' => [
                Rule::requiredIf(fn () => ! $this->hasFile('uploads') && empty($this->route('leaseTermination')->move_out_photos)),
                'array', 'min:1',
            ],
            'photos.*.url' => ['required', 'string'],
            'photos.*.taken_at' => ['nullable', 'date'],
            'deduction_amount' => ['nullable', 'integer', 'min:0'],
            'deduction_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Tome II §3.7 : restitution intégrale sauf déduction JUSTIFIÉE par
     * des dommages photographiés — la justification est donc obligatoire
     * dès qu'une déduction est demandée. `required_if` ne supporte pas
     * une comparaison ">0", d'où ce `sometimes()` explicite.
     */
    public function withValidator($validator): void
    {
        $validator->sometimes('deduction_reason', 'required', function ($input) {
            return ((int) ($input->deduction_amount ?? 0)) > 0;
        });
    }
}
