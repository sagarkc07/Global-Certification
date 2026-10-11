<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEPALI = 'ISO 9001 तपाईंको व्यवसायको लागि';

    private const ENGLISH = 'ISO 9001 for your business';

    /**
     * The website is English-only outside the festival greeting. A title staff changed is left alone.
     */
    public function up(): void
    {
        DB::table('hero_slides')->where('title', self::NEPALI)->update(['title' => self::ENGLISH]);
    }

    public function down(): void
    {
        DB::table('hero_slides')->where('title', self::ENGLISH)->update(['title' => self::NEPALI]);
    }
};
