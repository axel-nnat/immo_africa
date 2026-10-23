<?php

namespace App\Console\Commands;

use App\Enums\RentPaymentStatus;
use App\Models\RentPayment;
use App\Notifications\RentReminderNotification;
use Illuminate\Console\Command;

class SendRentReminders extends Command
{
    protected $signature = 'rent:send-reminders';

    protected $description = 'Envoie un rappel SMS pour chaque loyer dû dans 3 jours (Tome II §3.6)';

    public function handle(): int
    {
        $targetDate = today()->addDays(3);

        $payments = RentPayment::query()
            ->where('status', RentPaymentStatus::Due->value)
            ->whereDate('due_date', $targetDate)
            ->whereNull('reminder_sent_at')
            ->with('lease.tenant')
            ->get();

        foreach ($payments as $payment) {
            $payment->lease->tenant->notify(new RentReminderNotification($payment));
            $payment->update(['reminder_sent_at' => now()]);
        }

        $this->info("Rappels envoyés : {$payments->count()}");

        return self::SUCCESS;
    }
}
