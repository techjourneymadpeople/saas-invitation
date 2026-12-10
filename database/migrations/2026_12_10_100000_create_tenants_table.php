<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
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
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->default(TenantType::Personal->value)->index();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('custom_domain')->nullable()->unique();
            $table->json('branding')->nullable();
            $table->string('status')->default(TenantStatus::Active->value)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
