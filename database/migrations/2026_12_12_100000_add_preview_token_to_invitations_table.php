<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('preview_token', 64)->nullable()->unique()->after('is_published');
            $table->timestamp('preview_expires_at')->nullable()->after('preview_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropUnique(['preview_token']);
            $table->dropColumn(['preview_token', 'preview_expires_at']);
        });
    }
};
