<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class StoreListingVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing instanceof Listing
            && $this->user() !== null
            && $this->user()->can('update', $listing);
    }

    public function rules(): array
    {
        return [
            // Pas de transcodage (docs/decisions/0012) : on valide le
            // format/poids à l'entrée plutôt que de réencoder derrière.
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime', 'max:51200'], // 50 Mo
        ];
    }
}
