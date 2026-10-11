<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow', 80)->nullable();
            $table->string('title', 150);
            $table->string('subtitle', 300)->nullable();
            $table->string('image_path')->nullable();
            $table->string('primary_label', 40)->nullable();
            $table->string('primary_url')->nullable();
            $table->string('secondary_label', 40)->nullable();
            $table->string('secondary_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->string('summary', 300);
            $table->string('image_path')->nullable();
            $table->string('link_label', 40)->nullable();
            $table->string('link_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('group', 20)->index();
            $table->string('icon', 50)->default('sparkles');
            $table->string('title', 100);
            $table->string('description', 300);
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('logo_has_name')->default(false)->after('logo_path');
            $table->boolean('show_on_home')->default(true)->after('case_note')->index();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['show_on_home']);
            $table->dropColumn(['logo_has_name', 'show_on_home']);
        });

        Schema::dropIfExists('features');
        Schema::dropIfExists('services');
        Schema::dropIfExists('hero_slides');
    }
};
