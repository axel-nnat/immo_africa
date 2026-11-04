<?php

namespace App\Http\Resources;

use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Partner */
class PartnerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $admin = $request->user()?->role === 'admin';

        return array_filter([
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'coverage_cities' => $this->coverage_cities,
            'status' => $this->when($admin, $this->status),
            'contact_phone' => $this->when($admin, $this->contact_phone),
            'contact_email' => $this->when($admin, $this->contact_email),
            'notes' => $this->when($admin, $this->notes),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
