<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('festival_greetings', function (Blueprint $table) {
            $table->string('display', 20)->default('card')->after('theme');
            $table->string('image_path')->nullable()->after('display');
        });
    }

    public function down(): void
    {
        Schema::table('festival_greetings', function (Blueprint $table) {
            $table->dropColumn(['display', 'image_path']);
        });
    }
};
