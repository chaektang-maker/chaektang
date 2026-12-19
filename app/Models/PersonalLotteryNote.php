<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalLotteryNote extends Model
{
    protected $fillable = [
        'customer_id',
        'lotto_id',
        'draw_date',
        'number',
        'quantity',
        'cost',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'draw_date' => 'date',
            'quantity' => 'integer',
            'cost' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
