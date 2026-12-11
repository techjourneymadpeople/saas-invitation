<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wishes', function (Blueprint $table) {
            $table->index(['event_id', 'status', 'created_at'], 'wishes_event_status_created_idx');
        });

        Schema::table('gift_accounts', function (Blueprint $table) {
            $table->index(['event_id', 'is_active', 'sort'], 'gift_accounts_event_active_sort_idx');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->index(['event_id', 'email'], 'guests_event_email_idx');
            $table->index(['event_id', 'phone'], 'guests_event_phone_idx');
        });
    }

    public function down(): void
    {
        Schema::table('wishes', function (Blueprint $table) {
            $table->dropIndex('wishes_event_status_created_idx');
        });

        Schema::table('gift_accounts', function (Blueprint $table) {
            $table->dropIndex('gift_accounts_event_active_sort_idx');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex('guests_event_email_idx');
            $table->dropIndex('guests_event_phone_idx');
        });
    }
};
