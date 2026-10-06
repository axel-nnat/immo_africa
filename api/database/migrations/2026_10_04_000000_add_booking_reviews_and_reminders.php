<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unique(['booking_id', 'reviewer_id'], 'reviews_booking_reviewer_unique');
        });

        Schema::create('booking_review_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('days_after_completion');
            $table->timestamp('sent_at');
            $table->unique(
                ['booking_id', 'user_id', 'days_after_completion'],
                'booking_review_reminders_once_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_review_reminders');
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_booking_reviewer_unique');
            $table->dropConstrainedForeignId('booking_id');
        });
    }
};
