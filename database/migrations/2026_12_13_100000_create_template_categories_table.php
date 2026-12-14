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
        Schema::create('template_categories', function (Blueprint $table) {
            $table->id();
            $table->string('group', 20)->index(); // event | style
            $table->string('name', 100);
            $table->string('slug', 60);
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['group', 'slug']);
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->string('design_style', 50)->nullable()->index()->after('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropIndex(['design_style']);
            $table->dropColumn('design_style');
        });

        Schema::dropIfExists('template_categories');
    }
};
