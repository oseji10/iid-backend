<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalBriefAssetCostCentre extends Model
{
    protected $fillable = [
        'final_brief_id',
        'cost_centre_name',
        'local_content_value',
        'foreign_content_value',
        'sort_order',
    ];

    protected $casts = [
        'local_content_value' => 'decimal:2',
        'foreign_content_value' => 'decimal:2',
    ];

    public function finalBrief()
    {
        return $this->belongsTo(FinalBrief::class);
    }

    public function getTotalAttribute()
    {
        return $this->local_content_value + $this->foreign_content_value;
    }
}