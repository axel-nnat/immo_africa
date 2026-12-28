<?php

namespace App\Http\Resources;

use App\Enums\CniReviewStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'whatsapp_number' => $this->whatsapp_number,
            'city' => $this->city,
            'role' => $this->role,
            'verification' => [
                'level' => $this->verification_level,
                'badges' => $this->badges,
                'phone_verified' => $this->phone_verified,
                'identity_verified' => $this->identity_verified,
                'selfie_verified' => $this->selfie_verified,
                'land_title_verified' => $this->land_title_verified,
            ],
            'cni_review_status' => $this->cni_review_status->value,
            'cni_review_note' => $this->cni_review_status === CniReviewStatus::Rejected ? $this->cni_review_note : null,
            'reliability_score' => $this->reliability_score,
            'agent_certification_status' => $this->agent_certification_status,
            'profile_completed_at' => $this->profile_completed_at,
            'created_at' => $this->created_at,
        ];
    }
}
