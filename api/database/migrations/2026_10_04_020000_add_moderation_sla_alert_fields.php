<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            $table->timestamp('sla_warning_sent_at')->nullable();
            $table->timestamp('sla_breach_sent_at')->nullable();
            $table->string('video_processing_status', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            $table->dropColumn([
                'sla_warning_sent_at',
                'sla_breach_sent_at',
                'video_processing_status',
            ]);
        });
    }
};
