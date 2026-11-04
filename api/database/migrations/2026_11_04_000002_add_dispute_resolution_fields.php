<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lease_terminations', function (Blueprint $table): void {
            $table->timestamp('deposit_deadline_at')->nullable()->after('move_out_inspected_at');
            $table->timestamp('dispute_started_at')->nullable()->after('deposit_deadline_at');
            $table->timestamp('dispute_resolved_at')->nullable()->after('dispute_started_at');
        });
        Schema::table('disputes', function (Blueprint $table): void {
            $table->timestamp('escalation_due_at')->nullable()->after('status');
            $table->string('resolution_outcome')->nullable()->after('escalation_due_at');
            $table->unsignedBigInteger('retained_amount')->default(0)->after('resolution_outcome');
        });
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $table): void {
            $table->dropColumn(['escalation_due_at', 'resolution_outcome', 'retained_amount']);
        });
        Schema::table('lease_terminations', function (Blueprint $table): void {
            $table->dropColumn(['deposit_deadline_at', 'dispute_started_at', 'dispute_resolved_at']);
        });
    }
};
