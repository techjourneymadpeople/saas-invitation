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
        Schema::table('media_files', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('user_id')
                ->constrained('tenants')
                ->nullOnDelete();
            $table->unsignedBigInteger('size_bytes')->default(0)->after('size');
            $table->string('usage')->nullable()->after('alt_text')->index();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'created_at']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['size_bytes', 'usage']);
        });
    }
};
