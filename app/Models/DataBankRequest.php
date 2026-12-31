<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataBankRequest extends Model
{
    protected $fillable = [
        'extract_item_id', 'payload', 'status', 'requested_by',
        'reviewed_by', 'reviewed_at', 'review_note', 'item_id',
    ];

    protected $casts = [
        'payload' => 'array',
        'reviewed_at' => 'datetime',
    ];
}