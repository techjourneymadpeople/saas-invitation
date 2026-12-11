<?php

use App\Enums\CheckInMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('event_session_id')->constrained('event_sessions')->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('method', 20)->default(CheckInMethod::Qr->value);
            $table->unsignedInteger('pax_in')->default(1);
            $table->timestamp('checked_at');
            $table->timestamp('received_at');
            $table->string('client_uuid', 64)->unique();
            $table->string('device_label', 120)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['event_session_id', 'guest_id'], 'check_ins_session_guest_unique');
            $table->index(['tenant_id', 'event_id']);
            $table->index(['event_id', 'event_session_id', 'checked_at'], 'check_ins_event_session_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};
