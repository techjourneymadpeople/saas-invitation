<?php

use App\Enums\WishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('guests')->nullOnDelete();
            $table->string('author_name', 120);
            $table->text('message');
            $table->string('status', 20)->default(WishStatus::Pending->value)->index();
            $table->string('ip_hash', 64)->nullable();
            $table->dateTime('moderated_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'event_id']);
            $table->index(['invitation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishes');
    }
};
