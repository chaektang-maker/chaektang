<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('affiliate_products') && !Schema::hasColumn('affiliate_products', 'click_count')) {
            Schema::table('affiliate_products', function (Blueprint $table) {
                $table->unsignedBigInteger('click_count')->default(0)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('affiliate_products') && Schema::hasColumn('affiliate_products', 'click_count')) {
            Schema::table('affiliate_products', function (Blueprint $table) {
                $table->dropColumn('click_count');
            });
        }
    }
};
