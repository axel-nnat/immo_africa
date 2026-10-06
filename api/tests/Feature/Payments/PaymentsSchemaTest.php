<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('la table payments contient toutes les colonnes du module de paiement après migration', function () {
    foreach ([
        'payer_id', 'purpose', 'description', 'amount', 'currency', 'status', 'provider',
        'provider_reference', 'payment_url', 'payment_method', 'attempts', 'next_retry_at',
        'paid_at', 'failed_at', 'failure_reason', 'gateway_payload', 'escrow_partner_reference',
    ] as $column) {
        expect(Schema::hasColumn('payments', $column))->toBeTrue("colonne manquante : {$column}");
    }
});

it('la table de journal des webhooks existe', function () {
    expect(Schema::hasTable('payment_webhook_logs'))->toBeTrue();
});

it('payments:check-schema réussit sur le schéma migré', function () {
    $this->artisan('payments:check-schema')->assertExitCode(0);
});
