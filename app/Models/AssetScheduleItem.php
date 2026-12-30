<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetScheduleItem extends Model
{
    public const CATEGORIES = [
        'Building & Site Development',
        'Plant, Machinery & Equipment',
        'Miscellaneous',
    ];

    // Category => expenditure type => asset classes (empty when there is no third level)
    public const TAXONOMY = [
        'Building & Site Development' => [
            'Industrial Building Expenditure' => [],
            'Building Expenditure' => [],
        ],
        'Plant, Machinery & Equipment' => [
            'Industrial Plant Expenditure' => [],
            'Plant Expenditure' => [],
        ],
        'Miscellaneous' => [
            'Furniture & Fittings Expenditure' => [
                'Computer Hardware',
                'Computer Software',
                'Office Equipment',
                'Furniture & Fittings',
            ],
            'Motor Vehicle Expenditure' => [],
        ],
    ];

    protected $fillable = [
        'asset_schedule_id', 'category', 'expenditure_type', 'asset_class', 'source', 'description',
        'amount_claimed', 'amount_approved', 'disallowance', 'remark', 'sort_order',
    ];

    protected $casts = [
        'amount_claimed' => 'decimal:2',
        'amount_approved' => 'decimal:2',
        'disallowance' => 'decimal:2',
    ];

    public function assetSchedule()
    {
        return $this->belongsTo(AssetSchedule::class);
    }
}