<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('personal_lottery_notes')) {
            Schema::create('personal_lottery_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('lotto_id', 20)->index();
                $table->date('draw_date')->nullable()->index();
                $table->string('number', 10);
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('cost')->default(80);
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'lotto_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_lottery_notes');
    }
};
