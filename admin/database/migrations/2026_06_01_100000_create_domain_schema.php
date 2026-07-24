<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('manager')->after('password');
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('address_line');
            $table->text('address_full')->nullable();
            $table->string('city');
            $table->string('district');
            $table->string('property_type');
            $table->unsignedInteger('area_m2');
            $table->unsignedInteger('rent_monthly')->nullable();
            $table->text('rent_terms')->nullable();
            $table->longText('description')->nullable();
            $table->json('characteristics')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('featured_on_home')->default(false);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('alt')->nullable();
            $table->timestamps();
        });

        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('cover_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path');
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('fab_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('photo_path')->nullable();
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->longText('content');
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('comment')->nullable();
            $table->string('source');
            $table->string('page_url')->nullable();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32)->default('new');
            $table->boolean('consent');
            $table->timestamps();
        });

        Schema::create('main_page_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('hero_title');
            $table->string('hero_subtitle')->nullable();
            $table->json('advantages')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('main_page_settings');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('fab_settings');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('news');
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('properties');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
