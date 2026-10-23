<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Vérifie que la table `payments` réelle est compatible avec le code des Lots 6A+.
 * Évite de refaire l'erreur de l'Étape 5 (supposer un schéma sans le confirmer).
 */
class PaymentsCheckSchema extends Command
{
    protected $signature = 'payments:check-schema';

    protected $description = 'Vérifie les colonnes de la table payments attendues par le module de paiement';

    /** Colonnes écrites par le code du module. */
    private const REQUIRED = [
        'payable_type', 'payable_id', 'payer_id', 'purpose', 'description', 'amount', 'currency',
        'status', 'provider', 'provider_reference', 'payment_url', 'payment_method', 'attempts',
        'next_retry_at', 'paid_at', 'failed_at', 'failure_reason', 'gateway_payload',
        'escrow_partner_reference', 'created_at', 'updated_at',
    ];

    public function handle(): int
    {
        if (! Schema::hasTable('payments')) {
            $this->error('La table payments est introuvable. Lance php artisan migrate:status.');

            return self::FAILURE;
        }

        $columns = collect(Schema::getColumns('payments'))->keyBy('name');
        $problems = 0;

        $missing = array_values(array_filter(self::REQUIRED, fn (string $c) => ! $columns->has($c)));
        if ($missing !== []) {
            $problems++;
            $this->error('Colonnes manquantes : '.implode(', ', $missing));
        }

        // Colonnes NOT NULL sans valeur par défaut que le module ne renseigne pas : elles feraient échouer l'insertion.
        $handled = array_merge(self::REQUIRED, ['id']);
        $blocking = $columns
            ->reject(fn ($c, $name) => in_array($name, $handled, true) || $c['nullable'] || $c['default'] !== null || ($c['auto_increment'] ?? false))
            ->keys()
            ->all();
        if ($blocking !== []) {
            $problems++;
            $this->error('Colonnes NOT NULL sans défaut non gérées par le module : '.implode(', ', $blocking));
            $this->line('Ajoute-les au code (PaymentService::initiate) ou rends-les nullable via une migration additive.');
        }

        if (! class_exists(Payment::class)) {
            $problems++;
            $this->error('Le modèle App\\Models\\Payment est introuvable.');
        }

        $this->table(
            ['Colonne', 'Type', 'Nullable', 'Défaut'],
            $columns->map(fn ($c, $n) => [$n, $c['type_name'] ?? $c['type'] ?? '?', $c['nullable'] ? 'oui' : 'non', $c['default'] ?? '—'])->values()->all(),
        );

        if ($problems === 0) {
            $this->info('Schéma payments compatible avec le module de paiement.');
        }

        return $problems === 0 ? self::SUCCESS : self::FAILURE;
    }
}
