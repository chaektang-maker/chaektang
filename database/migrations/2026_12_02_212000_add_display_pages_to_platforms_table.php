<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('platforms') && !Schema::hasColumn('platforms', 'display_pages')) {
            Schema::table('platforms', function (Blueprint $table) {
                $table->json('display_pages')->nullable()->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('platforms') && Schema::hasColumn('platforms', 'display_pages')) {
            Schema::table('platforms', function (Blueprint $table) {
                $table->dropColumn('display_pages');
            });
        }
    }
};
