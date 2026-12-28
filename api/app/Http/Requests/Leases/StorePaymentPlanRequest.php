<?php

namespace App\Http\Requests\Leases;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // vérifié dans le contrôleur (convention projet)
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'installments' => ['required', 'integer', 'min:1', 'max:'.(int) config('payments.installments.max_count')],
        ];
    }
}
