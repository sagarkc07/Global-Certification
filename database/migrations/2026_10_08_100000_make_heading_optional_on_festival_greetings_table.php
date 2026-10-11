<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Greetings are Nepali-only by default now; the English line is optional.
     */
    public function up(): void
    {
        Schema::table('festival_greetings', function (Blueprint $table) {
            $table->string('heading', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('festival_greetings')->whereNull('heading')->update(['heading' => '']);

        Schema::table('festival_greetings', function (Blueprint $table) {
            $table->string('heading', 150)->nullable(false)->change();
        });
    }
};
