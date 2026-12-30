<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetScheduleItem extends Model
{
    public const CATEGORIES = [
        'BUILDING & SITE DEV',
        'MACHINERY & EQUIP',
        'INSTALLATION',
        'MISC. VEHICLES, ETC.',
    ];

    protected $fillable = [
        'asset_schedule_id',
        'category',
        'location',
        'description',
        'year',
        'amount_claimed',
        'amount_approved',
        'disallowance',
        'remark',
        'sort_order',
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