<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliate_products', function (Blueprint $table) {
            if (!Schema::hasColumn('affiliate_products', 'item_type')) {
                $table->string('item_type', 30)->default('general')->after('platform_id')->index();
            }
            if (!Schema::hasColumn('affiliate_products', 'item_code')) {
                $table->string('item_code', 60)->nullable()->after('title')->index();
            }
            if (!Schema::hasColumn('affiliate_products', 'price')) {
                $table->unsignedInteger('price')->nullable()->after('item_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_products', function (Blueprint $table) {
            foreach (['price', 'item_code', 'item_type'] as $col) {
                if (Schema::hasColumn('affiliate_products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
