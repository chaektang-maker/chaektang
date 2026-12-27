<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('number_wanted_requests')) {
            return;
        }

        Schema::create('number_wanted_requests', function (Blueprint $table) {
            $table->id();
            $table->string('item_type', 30)->index(); // phone | license_plate
            $table->string('desired_number', 50)->index();
            $table->string('budget', 80)->nullable();
            $table->string('contact_info', 120);
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('open')->index(); // open | fulfilled | closed
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_wanted_requests');
    }
};
