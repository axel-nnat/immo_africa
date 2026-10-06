<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('reference', 64)->nullable()->unique();
            $table->unsignedSmallInteger('units')->nullable();
            $table->unsignedBigInteger('unit_price_amount')->nullable();
            $table->unsignedBigInteger('subtotal_amount')->nullable();
            $table->unsignedBigInteger('seeker_fee_amount')->nullable();
            $table->unsignedBigInteger('owner_fee_amount')->nullable();
            $table->unsignedBigInteger('total_amount')->nullable();
            $table->unsignedBigInteger('owner_net_amount')->nullable();
            $table->unsignedSmallInteger('seeker_fee_rate_basis_points')->nullable();
            $table->unsignedSmallInteger('owner_fee_rate_basis_points')->nullable();
            $table->unsignedSmallInteger('response_hours')->nullable();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('preauthorized_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('auto_declined_at')->nullable();
            $table->timestamp('payment_failed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->unique(
                ['seeker_id', 'idempotency_key'],
                'bookings_seeker_idempotency_key_unique',
            );
        });

        DB::table('bookings')
            ->where('status', 'confirmed')
            ->update(['status' => 'accepted']);

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');

        DB::table('bookings')
            ->where('status', 'accepted')
            ->update(['status' => 'confirmed']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_reference_unique');
            $table->dropUnique('bookings_seeker_idempotency_key_unique');
            $table->dropColumn([
                'reference',
                'units',
                'unit_price_amount',
                'subtotal_amount',
                'seeker_fee_amount',
                'owner_fee_amount',
                'total_amount',
                'owner_net_amount',
                'seeker_fee_rate_basis_points',
                'owner_fee_rate_basis_points',
                'response_hours',
                'response_due_at',
                'preauthorized_at',
                'accepted_at',
                'declined_at',
                'auto_declined_at',
                'payment_failed_at',
                'cancelled_at',
                'completed_at',
                'idempotency_key',
            ]);
        });
    }
};
