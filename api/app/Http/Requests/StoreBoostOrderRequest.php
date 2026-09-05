<?php

namespace App\Http\Requests;

use App\Enums\BoostPlan;
use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBoostOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing instanceof Listing
            && $this->user() !== null
            && $this->user()->can('boost', $listing);
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::enum(BoostPlan::class)],
        ];
    }
}
