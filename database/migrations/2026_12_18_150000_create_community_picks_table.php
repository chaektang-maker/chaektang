<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('community_picks')) {
            return;
        }

        Schema::create('community_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('lotto_id', 20)->index();
            $table->date('draw_date')->nullable()->index();
            $table->string('two_digit', 2);
            $table->string('three_digit', 3)->nullable();
            $table->string('comment', 160)->nullable();
            $table->timestamp('evaluated_at')->nullable()->index();
            $table->boolean('is_two_direct_hit')->default(false);
            $table->boolean('is_two_reverse_hit')->default(false);
            $table->boolean('is_three_direct_hit')->default(false);
            $table->boolean('is_three_tod_hit')->default(false);
            $table->json('matched_labels')->nullable();
            $table->unsignedSmallInteger('points')->default(0)->index();
            $table->timestamps();

            $table->unique(['customer_id', 'lotto_id'], 'community_picks_customer_draw_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_picks');
    }
};
