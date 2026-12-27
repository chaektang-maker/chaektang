<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NumberWantedRequest extends Model
{
    protected $fillable = [
        'item_type',
        'desired_number',
        'budget',
        'contact_info',
        'note',
        'status',
        'ip_address',
    ];
}
