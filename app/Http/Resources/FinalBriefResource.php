<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FinalBriefResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'companyId' => $this->company_id,
            'companyName' => $this->company_name_snapshot ?? optional($this->company)->companyName,
            'companyAddress' => $this->company_address_snapshot ?? optional($this->company)->companyAddress,
            'locationOfAssets' => $this->location_of_assets,
            'yearOfClaim' => $this->year_of_claim,

            'niceRefNo' => $this->nice_ref_no,
            'niceRefPage' => $this->nice_ref_page,
            'applicationFeeCode' => $this->application_fee_code,
            'applicationFeePage' => $this->application_fee_page,
            'lateNotificationFineCode' => $this->late_notification_fine_code,
            'lateNotificationFinePage' => $this->late_notification_fine_page,
            'collectionFeeCode' => $this->collection_fee_code,
            'collectionFeePage' => $this->collection_fee_page,
            'returnSummaryPage' => $this->return_summary_page,
            'projectCompletionFormsPages' => $this->project_completion_forms_pages,
            'preInspectionReviewPages' => $this->pre_inspection_review_pages,
            'dateOfInspection' => optional($this->date_of_inspection)->format('Y-m-d'),
            'inspectionReportPages' => $this->inspection_report_pages,
            'evaluationReportPage' => $this->evaluation_report_page,

            // Fixed constant — see FinalBrief::SOURCE_OF_FUNDING (item 4).
            'sourceOfFunding' => $this->source_of_funding,

            'amountClaimed' => (float) $this->amount_claimed,
            'amountRecommended' => (float) $this->amount_recommended,

            // Computed: amount_claimed - amount_recommended, never negative (item 5).
            'disallowanceAmount' => (float) $this->disallowance_amount,
            'disallowanceComment' => $this->disallowance_comment,

            'hasTransfer' => (bool) $this->has_transfer,
            'transferComment' => $this->transfer_comment,

            'officerName' => $this->officer_name,
            'officerDesignation' => $this->officer_designation,
            'officerSignatureDate' => optional($this->officer_signature_date)->format('Y-m-d'),

            'status' => $this->status,

            'assetCostCentres' => $this->assetCostCentres->map(fn ($row) => [
                'id' => $row->id,
                'costCentreName' => $row->cost_centre_name,
                'localContentValue' => (float) $row->local_content_value,
                'foreignContentValue' => (float) $row->foreign_content_value,
                'total' => (float) $row->total,
            ]),

            'totalLocalContent' => (float) $this->total_local_content,
            'totalForeignContent' => (float) $this->total_foreign_content,
            'grandTotal' => (float) $this->grand_total,

            'hasCertificate' => $this->relationLoaded('certificate') ? (bool) $this->certificate : null,

            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}