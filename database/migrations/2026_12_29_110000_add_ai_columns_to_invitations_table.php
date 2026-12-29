<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->longText('custom_html')->nullable()->after('content');
            $table->longText('custom_css')->nullable()->after('custom_html');
            $table->json('ai_preferences')->nullable()->after('custom_css');
            $table->json('ai_chat_history')->nullable()->after('ai_preferences');
            $table->unsignedInteger('ai_generations_used')->default(0)->after('ai_chat_history');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn([
                'custom_html',
                'custom_css',
                'ai_preferences',
                'ai_chat_history',
                'ai_generations_used',
            ]);
        });
    }
};
