<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Seul moyen de créer un administrateur : le rôle n'est jamais proposé à
 * l'inscription (Tome II 1.2, « accès strictement interne »).
 */
class MakeAdmin extends Command
{
    protected $signature = 'immoafrica:make-admin {phone : Numéro au format +237XXXXXXXXX} {--name= : Nom affiché}';

    protected $description = 'Donne le rôle administrateur au compte lié à ce numéro (créé si besoin)';

    public function handle(): int
    {
        $phone = (string) $this->argument('phone');

        if (preg_match('/^\+237[0-9]{9}$/', $phone) !== 1) {
            $this->error('Le numéro doit être au format +237 suivi de 9 chiffres.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['phone' => $phone]);

        if ($user->exists && ! in_array($user->role, [null, 'admin'], true)
            && ! $this->confirm("Ce compte a déjà le rôle « {$user->role} ». Le remplacer ?")) {
            return self::FAILURE;
        }

        $user->forceFill([
            'role' => 'admin',
            'name' => $this->option('name') ?: ($user->name ?: 'Administrateur'),
        ])->save();

        $this->info("{$phone} est administrateur. Il se connecte sur le site avec son numéro.");

        return self::SUCCESS;
    }
}
