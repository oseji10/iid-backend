<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinalBrief extends Model
{
    use HasFactory;

    /** Source of funding is fixed system-wide — see boot() below (item 4). */
    public const SOURCE_OF_FUNDING = 'INTERNALLY GENERATED';

    protected $fillable = [
        'company_id',
        'company_name_snapshot',
        'company_address_snapshot',
        'location_of_assets',
        'year_of_claim',
        'nice_ref_no',
        'nice_ref_page',
        'application_fee_code',
        'application_fee_page',
        'late_notification_fine_code',
        'late_notification_fine_page',
        'collection_fee_code',
        'collection_fee_page',
        'return_summary_page',
        'project_completion_forms_pages',
        'pre_inspection_review_pages',
        'date_of_inspection',
        'inspection_report_pages',
        'evaluation_report_page',
        'source_of_funding',
        'amount_claimed',
        'amount_recommended',
        'disallowance_amount',
        'disallowance_comment',
        'has_transfer',
        'transfer_comment',
        'officer_name',
        'officer_designation',
        'officer_signature_date',
        'status',
    ];

    protected $casts = [
        'date_of_inspection' => 'date',
        'officer_signature_date' => 'date',
        'amount_claimed' => 'decimal:2',
        'amount_recommended' => 'decimal:2',
        'disallowance_amount' => 'decimal:2',
        'has_transfer' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (FinalBrief $brief) {
            // Item 4: source_of_funding is a fixed constant. Whatever was
            // posted from the client is overwritten here so it can never
            // drift, even if an older frontend build still sends a value.
            $brief->source_of_funding = self::SOURCE_OF_FUNDING;

            // Item 5: disallowance is computed, not entered.
            $brief->disallowance_amount = max(
                (float) $brief->amount_claimed - (float) $brief->amount_recommended,
                0
            );

            // Item 2: transfer comment only makes sense when a transfer
            // actually happened. Clear stale comments if unchecked so old
            // text can't linger and silently reappear later.
            if (! $brief->has_transfer) {
                $brief->transfer_comment = null;
            }

            // Item 1: same idea for disallowance — clear any stale comment
            // once the disallowance amount returns to zero.
            if ((float) $brief->disallowance_amount <= 0) {
                $brief->disallowance_comment = null;
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'companyId');
    }

    public function assetCostCentres()
    {
        return $this->hasMany(FinalBriefAssetCostCentre::class)->orderBy('sort_order');
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    /**
     * The Asset Schedule for the same company + year, if one has been
     * captured — Asset Schedule now comes BEFORE Final Brief in the
     * workflow (Asset Schedule -> Evaluation -> Final Brief), so this is
     * a same-company/same-year lookup rather than a formal foreign key.
     */
    public function matchingAssetSchedule()
    {
        return AssetSchedule::where('company_id', $this->company_id)
            ->where('year_of_claim', $this->year_of_claim)
            ->first();
    }

    public function issuanceLetter()
    {
        return $this->hasOne(IssuanceLetter::class);
    }

    public function getTotalLocalContentAttribute()
    {
        return $this->assetCostCentres->sum('local_content_value');
    }

    public function getTotalForeignContentAttribute()
    {
        return $this->assetCostCentres->sum('foreign_content_value');
    }

    public function getGrandTotalAttribute()
    {
        return $this->total_local_content + $this->total_foreign_content;
    }
}