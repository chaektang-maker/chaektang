<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateProduct extends Model
{
    protected $fillable = [
        'platform_id',
        'item_type',
        'title',
        'item_code',
        'price',
        'description',
        'image_url',
        'affiliate_url',
        'sort_order',
        'is_active',
        'click_count',
    ];

    protected $casts = [
        'price' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'click_count' => 'integer',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }
}
