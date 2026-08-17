<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Avis mutuels après transaction. Relation POLYMORPHIQUE (reviewable) plutôt
 * que deux FK nullables (application_id / booking_id) dont une seule aurait
 * été renseignée à la fois — même logique que `payments`, voir
 * docs/decisions/0002, point 4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();

            $table->morphs('reviewable'); // Application (longue durée) ou Booking (courte durée)

            $table->unsignedTinyInteger('rating'); // 1 à 5
            $table->text('comment')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
