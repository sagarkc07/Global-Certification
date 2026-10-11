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
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand', 60)->nullable()->after('name')->index();
            $table->string('model_number', 60)->nullable()->after('brand');
            $table->unsignedSmallInteger('screen_size')->nullable()->after('model_number')->index();
            $table->string('resolution', 20)->nullable()->after('screen_size')->index();
            $table->string('panel_type', 20)->nullable()->after('resolution')->index();
            $table->string('smart_platform', 20)->nullable()->after('panel_type')->index();
            $table->unsignedSmallInteger('refresh_rate')->nullable()->after('smart_platform');
            $table->string('stock_status', 20)->default('in_stock')->after('price_note')->index();
            $table->json('highlights')->nullable()->after('description');
            $table->json('specifications')->nullable()->after('highlights');
            $table->json('gallery')->nullable()->after('image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['brand']);
            $table->dropIndex(['screen_size']);
            $table->dropIndex(['resolution']);
            $table->dropIndex(['panel_type']);
            $table->dropIndex(['smart_platform']);
            $table->dropIndex(['stock_status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'brand', 'model_number', 'screen_size', 'resolution', 'panel_type', 'smart_platform',
                'refresh_rate', 'stock_status', 'highlights', 'specifications', 'gallery',
            ]);
        });
    }
};
