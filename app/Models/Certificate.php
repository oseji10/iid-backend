<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = [
        'final_brief_id',
        'iid_no',
        'date_of_issue',
        'address_and_location',
        'nigerian_equity_percent',
        'foreign_equity_percent',
        'local_loans_percent',
        'foreign_loans_percent',
        'previous_investment_year',
        'previous_acceptance_reference',
        'previous_investment_amount',
        'total_investment_to_date',
    ];

    protected $casts = [
        'date_of_issue' => 'date',
        'nigerian_equity_percent' => 'decimal:2',
        'foreign_equity_percent' => 'decimal:2',
        'local_loans_percent' => 'decimal:2',
        'foreign_loans_percent' => 'decimal:2',
        'previous_investment_amount' => 'decimal:2',
        'total_investment_to_date' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (Certificate $certificate) {
            // Item 10: total investment to date = previous investment +
            // this brief's recommended amount. Always recomputed on save
            // so it can never drift out of sync with either input.
            $finalBrief = $certificate->relationLoaded('finalBrief')
                ? $certificate->finalBrief
                : FinalBrief::find($certificate->final_brief_id);

            $amountRecommended = $finalBrief?->amount_recommended ?? 0;

            $certificate->total_investment_to_date =
                (float) ($certificate->previous_investment_amount ?? 0) + (float) $amountRecommended;
        });
    }

    public function finalBrief()
    {
        return $this->belongsTo(FinalBrief::class);
    }
}