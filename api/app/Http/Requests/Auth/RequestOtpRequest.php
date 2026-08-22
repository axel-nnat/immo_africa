<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RequestOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Format volontairement large (+237 puis 9 chiffres) : à
            // resserrer sur les préfixes mobiles exacts en vigueur si tu
            // les connais plus précisément que moi.
            'phone' => ['required', 'string', 'regex:/^\+237[0-9]{9}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Le numéro doit être au format camerounais : +237 suivi de 9 chiffres.',
        ];
    }
}
