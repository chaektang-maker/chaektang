<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class HouseNumberRule extends Model
{
    protected $fillable = [
        'root_digit',
        'element',
        'title',
        'meaning',
        'best_for',
        'caution',
        'score',
        'remedy_items',
    ];

    protected function casts(): array
    {
        return [
            'root_digit' => 'integer',
            'score' => 'integer',
            'remedy_items' => 'array',
        ];
    }

    public static function ensureTableExists(): void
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
}
