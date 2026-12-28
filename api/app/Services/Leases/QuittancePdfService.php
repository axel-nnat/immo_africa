<?php

namespace App\Services\Leases;

use App\Models\RentPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class QuittancePdfService
{
    public function generate(RentPayment $payment): string
    {
        $lease = $payment->lease;

        $pdf = Pdf::loadView('pdf.quittance', [
            'payment' => $payment,
            'tenant_name' => $lease->tenant->name,
            'landlord_name' => $lease->landlord->name,
            'listing_title' => $lease->listing->title ?? null,
            'listing_ville' => $lease->listing->city ?? null,
            'listing_quartier' => $lease->listing->neighborhood ?? null,
        ]);

        $path = "quittances/lease-{$lease->id}-month-{$payment->month_number}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }
}
