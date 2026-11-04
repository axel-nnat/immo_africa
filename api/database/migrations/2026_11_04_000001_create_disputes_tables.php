<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $table): void {
            $table->id();
            $table->string('disputable_type');
            $table->unsignedBigInteger('disputable_id');
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('respondent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('mediator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->string('status')->default('open');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamps();
            $table->index(['disputable_type', 'disputable_id']);
            $table->index(['status', 'mediator_id']);
        });

        Schema::create('dispute_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('action');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('seeker', 'owner', 'agent', 'admin', 'mediator') NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('seeker', 'owner', 'agent', 'admin') NULL");
        }

        Schema::dropIfExists('dispute_audits');
        Schema::dropIfExists('disputes');
    }
};
