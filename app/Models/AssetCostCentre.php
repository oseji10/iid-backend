<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetCostCentre extends Model
{
    protected $table = 'asset_cost_centres';

    protected $fillable = [
        'final_brief_id',
        'cost_centre_name',
        'local_content_value',
        'foreign_content_value',
        'sort_order',
    ];

    protected $casts = [
        'local_content_value' => 'float',
        'foreign_content_value' => 'float',
    ];

    public function finalBrief(): BelongsTo
    {
        return $this->belongsTo(FinalBrief::class);
    }

    public function getTotalAttribute(): float
    {
        return $this->local_content_value + $this->foreign_content_value;
    }
}