<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'platform_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('platform_id')
                ->nullable()
                ->after('source_id')
                ->constrained('platforms')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'platform_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('platform_id');
        });
    }
};
