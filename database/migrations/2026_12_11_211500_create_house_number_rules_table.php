<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('house_number_rules')) {
            Schema::create('house_number_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('root_digit')->unique();
                $table->string('element', 255);
                $table->string('title', 255);
                $table->text('meaning');
                $table->text('best_for')->nullable();
                $table->text('caution')->nullable();
                $table->unsignedTinyInteger('score')->default(80);
                $table->json('remedy_items')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('house_number_rules');
    }
};
