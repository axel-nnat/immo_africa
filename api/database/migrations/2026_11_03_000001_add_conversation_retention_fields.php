<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable()->after('last_message_at');
            $table->timestamp('purge_requested_at')->nullable()->after('archived_at');
            $table->timestamp('purged_at')->nullable()->after('purge_requested_at');
            $table->index(['archived_at', 'purge_requested_at']);
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropIndex(['archived_at', 'purge_requested_at']);
            $table->dropColumn(['archived_at', 'purge_requested_at', 'purged_at']);
        });
    }
};
