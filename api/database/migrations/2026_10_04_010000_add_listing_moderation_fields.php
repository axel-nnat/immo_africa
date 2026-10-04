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
        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('moderation_submitted_at')->nullable();
            $table->timestamp('moderation_decided_at')->nullable();
            $table->string('moderation_reason_code', 64)->nullable();
            $table->text('moderation_message')->nullable();
            $table->index(['status', 'moderation_submitted_at']);
        });

        DB::table('listings')
            ->where('status', 'pending_moderation')
            ->update([
                'moderation_submitted_at' => DB::raw('COALESCE(updated_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['status', 'moderation_submitted_at']);
            $table->dropColumn([
                'moderation_submitted_at',
                'moderation_decided_at',
                'moderation_reason_code',
                'moderation_message',
            ]);
        });
    }
};
