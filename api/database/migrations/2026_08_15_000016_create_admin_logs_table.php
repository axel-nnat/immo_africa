<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des actions de modération/admin (Tome III 6.1 : "Journalisation de
 * toute action administrative, horodatée et attribuée"). Relation
 * POLYMORPHIQUE (subject) : une action peut cibler une annonce, un
 * utilisateur, un litige, etc. — même logique que `payments`/`reviews`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('action'); // ex. "listing.approved", "listing.rejected", "user.suspended"

            $table->nullableMorphs('subject'); // nullable : certaines actions n'ont pas de cible unique (ex. export global)
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['admin_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }
};
