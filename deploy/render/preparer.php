<?php

// Prépare la base et la recherche à chaque démarrage, en un seul processus :
// avec 0,1 processeur, chaque lancement séparé d'artisan coûte plusieurs secondes.

use App\Models\Listing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\ConsoleOutput;

require '/srv/api/vendor/autoload.php';
$app = require '/srv/api/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$sortie = new ConsoleOutput;
$lancer = function (string $commande, array $options = []) use ($kernel, $sortie): void {
    if ($kernel->call($commande, $options, $sortie) !== 0) {
        throw new RuntimeException("La commande {$commande} a échoué.");
    }
};

DB::statement('CREATE SCHEMA IF NOT EXISTS immoafrica');
$lancer('migrate', ['--force' => true]);
if (DB::table('inspection_criteria')->doesntExist()) {
    $lancer('db:seed', ['--class' => 'FaqBotUserSeeder', '--force' => true]);
    $lancer('db:seed', ['--class' => 'InspectionCriteriaSeeder', '--force' => true]);
}

// Render gratuit n'a pas de terminal : l'administrateur est désigné par une variable.
if ($telephone = getenv('ADMIN_PHONE')) {
    $lancer('immoafrica:make-admin', ['phone' => $telephone, '--name' => getenv('ADMIN_NAME') ?: 'Administrateur']);
}

// Espace public des photos dans Supabase.
DB::statement("INSERT INTO storage.buckets (id, name, public) VALUES ('photos', 'photos', true) ON CONFLICT (id) DO NOTHING");

// La recherche repart de zéro à chaque réveil : le disque de Render est effacé.
$lancer('scout:sync-index-settings');
$lancer('scout:import', ['model' => Listing::class]);

$lancer('config:cache');
$lancer('route:cache');
$lancer('view:cache');
