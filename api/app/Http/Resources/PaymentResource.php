<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = PaymentStatus::fromValue($this->status);

        return [
            'id' => $this->id,
            'purpose' => $this->purpose,
            'amount' => (int) $this->amount,
            'currency' => $this->currency,
            'status' => $status?->value,
            // Le lien de paiement n'a de sens que tant que le paiement est en attente.
            'payment_url' => $status === PaymentStatus::Pending ? ($this->payment_url ?: null) : null,
            'simulated' => $this->isSimulated(),
            'payment_method' => $this->payment_method,
            'paid_at' => $this->paid_at,
            'attempts' => (int) $this->attempts,
            // Message clair, jamais le code technique interne.
            'message' => match ($status) {
                PaymentStatus::Pending => 'Paiement en attente de confirmation.',
                PaymentStatus::Succeeded => 'Paiement confirmé.',
                PaymentStatus::Failed => 'Le paiement n\'a pas abouti. Vous pouvez réessayer.',
                PaymentStatus::Expired => 'Le délai de paiement est dépassé.',
                PaymentStatus::NeedsReview => 'Votre paiement est en cours de vérification par notre équipe.',
                default => null,
            },
        ];
    }
}
