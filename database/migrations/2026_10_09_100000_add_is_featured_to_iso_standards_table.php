<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso_standards', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('iso_standards', function (Blueprint $table) {
            $table->dropColumn('is_featured');
        });
    }
};
