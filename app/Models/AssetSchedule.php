<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetSchedule extends Model
{
    protected $fillable = [
        'company_id',
        'year_of_claim',
        'date_of_inspection',
        'nice_no',
        'period_from',
        'period_to',
        'nature_of_business',
    ];

    protected $casts = [
        'date_of_inspection' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'companyId');
    }

    public function items()
    {
        return $this->hasMany(AssetScheduleItem::class)->orderBy('sort_order');
    }

    /**
     * The Final Brief for the same company + year, once one exists (it's
     * created later in the workflow via Evaluation::pushToFinalBriefs, or
     * directly) — not a formal foreign key, just a same-company/same-year
     * lookup so the UI can link the two together.
     */
    public function matchingFinalBrief()
    {
        return FinalBrief::where('company_id', $this->company_id)
            ->where('year_of_claim', $this->year_of_claim)
            ->first();
    }

    public function getTotalClaimedAttribute()
    {
        return $this->items->sum('amount_claimed');
    }

    public function getTotalApprovedAttribute()
    {
        return $this->items->sum('amount_approved');
    }

    public function getTotalDisallowanceAttribute()
    {
        return $this->items->sum('disallowance');
    }
}