<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('festival_greetings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('theme', 30);
            $table->string('greeting_ne', 120);
            $table->string('heading', 150);
            $table->string('message', 300)->nullable();
            $table->string('link_label', 60);
            $table->string('link_url')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('festival_greetings');
    }
};
