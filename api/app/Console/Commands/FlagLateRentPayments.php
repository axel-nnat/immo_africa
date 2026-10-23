<?php

namespace App\Console\Commands;

use App\Enums\RentPaymentStatus;
use App\Models\RentPayment;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\LatePaymentAlertNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class FlagLateRentPayments extends Command
{
    protected $signature = 'rent:flag-late-payments';

    protected $description = 'Passe en retard les loyers dus depuis plus de 5 jours et alerte propriétaire + garant (Tome II §3.6)';

    public function handle(): int
    {
        $threshold = today()->subDays(5);

        $payments = RentPayment::query()
            ->where('status', RentPaymentStatus::Due->value)
            ->whereDate('due_date', '<=', $threshold)
            ->whereNull('late_alert_sent_at')
            ->with('lease.landlord', 'lease.application')
            ->get();

        foreach ($payments as $payment) {
            $payment->update(['status' => RentPaymentStatus::Late]);

            $lease = $payment->lease;
            $lease->landlord->notify(new LatePaymentAlertNotification($payment));

            $guarantorPhone = $lease->application?->guarantor_info['phone'] ?? null;
            if ($guarantorPhone) {
                Notification::route(SmsChannel::class, $guarantorPhone)
                    ->notify(new LatePaymentAlertNotification($payment));
            }

            $payment->update(['late_alert_sent_at' => now()]);
        }

        $this->info("Loyers passés en retard : {$payments->count()}");

        return self::SUCCESS;
    }
}
