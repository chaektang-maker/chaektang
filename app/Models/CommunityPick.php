<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPick extends Model
{
    protected $fillable = [
        'customer_id',
        'lotto_id',
        'draw_date',
        'two_digit',
        'three_digit',
        'comment',
        'evaluated_at',
        'is_two_direct_hit',
        'is_two_reverse_hit',
        'is_three_direct_hit',
        'is_three_tod_hit',
        'matched_labels',
        'points',
    ];

    protected $casts = [
        'draw_date' => 'date',
        'evaluated_at' => 'datetime',
        'is_two_direct_hit' => 'boolean',
        'is_two_reverse_hit' => 'boolean',
        'is_three_direct_hit' => 'boolean',
        'is_three_tod_hit' => 'boolean',
        'matched_labels' => 'array',
        'points' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
