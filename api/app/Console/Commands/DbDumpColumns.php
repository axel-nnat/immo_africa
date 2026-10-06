<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Affiche les colonnes réelles de tables du projet (type, NULL, défaut) — y compris les ENUM natifs MySQL.
 * Sert à confirmer un schéma AVANT d'écrire du code dessus (leçon des Étapes 5 et 6).
 */
class DbDumpColumns extends Command
{
    protected $signature = 'db:dump-columns {tables* : Noms de tables}';

    protected $description = 'Affiche les colonnes réelles des tables données (type, nullable, défaut)';

    public function handle(): int
    {
        foreach ((array) $this->argument('tables') as $table) {
            if (! Schema::hasTable($table)) {
                $this->line("## {$table} : ABSENTE");

                continue;
            }

            $this->line("## {$table}");
            foreach (Schema::getColumns($table) as $column) {
                $this->line(sprintf(
                    '  %s | %s | %s | défaut=%s',
                    $column['name'],
                    $column['type'] ?? $column['type_name'] ?? '?',
                    $column['nullable'] ? 'NULL' : 'NOT NULL',
                    $column['default'] ?? '—',
                ));
            }
        }

        return self::SUCCESS;
    }
}
