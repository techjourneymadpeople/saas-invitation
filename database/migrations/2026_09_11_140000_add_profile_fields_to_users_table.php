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
        Schema::table('users', function (Blueprint $table) {
            // Photo Profile
            $table->string('avatar_url')->nullable()->after('email');

            // Names
            $table->string('nickname')->nullable()->after('name');
            $table->string('name_with_title')->nullable()->after('nickname');

            // Contact & Bio
            $table->string('phone')->nullable()->after('name_with_title');
            $table->text('bio')->nullable()->after('phone');

            // Birth Info
            $table->string('birth_place')->nullable()->after('bio');
            $table->date('birth_date')->nullable()->after('birth_place');

            // Profession & Hobby
            $table->string('occupation')->nullable()->after('birth_date');
            $table->string('hobby')->nullable()->after('occupation');

            // Address
            $table->text('address')->nullable()->after('hobby');

            // Social Media Links
            $table->string('social_tiktok')->nullable()->after('address');
            $table->string('social_youtube')->nullable()->after('social_tiktok');
            $table->string('social_facebook')->nullable()->after('social_youtube');
            $table->string('social_instagram')->nullable()->after('social_facebook');
            $table->string('social_twitter')->nullable()->after('social_instagram');
            $table->string('social_linkedin')->nullable()->after('social_twitter');
            $table->string('social_website')->nullable()->after('social_linkedin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'avatar_url',
                'nickname',
                'name_with_title',
                'phone',
                'bio',
                'birth_place',
                'birth_date',
                'occupation',
                'hobby',
                'address',
                'social_tiktok',
                'social_youtube',
                'social_facebook',
                'social_instagram',
                'social_twitter',
                'social_linkedin',
                'social_website',
            ]);
        });
    }
};
