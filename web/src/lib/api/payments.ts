import { ApiError, apiRequest } from "./client";

export interface Payment {
  id: number;
  amount: number;
  status: "pending" | "succeeded" | "failed" | "expired" | "needs_review";
  payment_url: string | null;
  /** Vrai tant qu'aucun opérateur n'est relié : aucun argent n'est débité. */
  simulated: boolean;
  message: string | null;
}

/** Le lien de paiement vient de l'opérateur : on n'ouvre qu'une adresse sécurisée. */
export function checkoutUrl(payment: Payment): string | null {
  return payment.payment_url?.startsWith("https://") ? payment.payment_url : null;
}

export function answerSimulated(payment: Payment, accepted: boolean): Promise<Payment> {
  return apiRequest<Payment>(`/payments/${payment.id}/simulated-answer`, "POST", { accepted });
}

export function readPayment(payment: Payment): Promise<Payment> {
  return apiRequest<Payment>(`/payments/${payment.id}`);
}

export function paymentError(cause: unknown): string {
  return cause instanceof ApiError ? cause.message : "Le paiement n’a pas pu être ouvert. Réessayez.";
}
