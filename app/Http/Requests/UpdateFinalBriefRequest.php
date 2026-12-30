<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFinalBriefRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => ['sometimes', 'integer', 'exists:companies,id'],

            'location_of_assets' => ['nullable', 'string', 'max:255'],
            'year_of_claim' => ['sometimes', 'string', 'max:9'],

            'nice_ref_no' => ['nullable', 'string', 'max:100'],
            'nice_ref_page' => ['nullable', 'string', 'max:50'],
            'application_fee_code' => ['nullable', 'string', 'max:100'],
            'application_fee_page' => ['nullable', 'string', 'max:50'],
            'late_notification_fine_code' => ['nullable', 'string', 'max:100'],
            'late_notification_fine_page' => ['nullable', 'string', 'max:50'],
            'collection_fee_code' => ['nullable', 'string', 'max:100'],
            'collection_fee_page' => ['nullable', 'string', 'max:50'],
            'return_summary_page' => ['nullable', 'string', 'max:50'],
            'project_completion_forms_pages' => ['nullable', 'string', 'max:50'],
            'pre_inspection_review_pages' => ['nullable', 'string', 'max:50'],
            'date_of_inspection' => ['nullable', 'date'],
            'inspection_report_pages' => ['nullable', 'string', 'max:50'],
            'evaluation_report_page' => ['nullable', 'string', 'max:50'],

            'source_of_funding' => ['nullable', 'string'],

            'amount_claimed' => ['sometimes', 'numeric', 'min:0'],
            'amount_recommended' => ['sometimes', 'numeric', 'min:0'],

            'disallowance_comment' => ['nullable', 'string'],

            'has_transfer' => ['nullable', 'boolean'],
            'transfer_comment' => ['nullable', 'string', 'required_if:has_transfer,true'],

            'officer_name' => ['nullable', 'string', 'max:255'],
            'officer_designation' => ['nullable', 'string', 'max:100'],
            'officer_signature_date' => ['nullable', 'date'],

            'status' => ['nullable', 'in:draft,finalized'],

            'asset_cost_centres' => ['sometimes', 'array', 'min:1'],
            'asset_cost_centres.*.cost_centre_name' => ['required_with:asset_cost_centres', 'string', 'max:255'],
            'asset_cost_centres.*.local_content_value' => ['required_with:asset_cost_centres', 'numeric', 'min:0'],
            'asset_cost_centres.*.foreign_content_value' => ['required_with:asset_cost_centres', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (! $this->has('amount_claimed') && ! $this->has('amount_recommended')) {
                return; // neither amount is changing, nothing to check
            }

            $finalBrief = $this->route('finalBrief') ?? $this->route('final_brief');

            $claimed = (float) $this->input('amount_claimed', $finalBrief->amount_claimed ?? 0);
            $recommended = (float) $this->input('amount_recommended', $finalBrief->amount_recommended ?? 0);
            $wouldDisallow = $claimed - $recommended > 0;

            if ($wouldDisallow && ! $this->filled('disallowance_comment')) {
                $validator->errors()->add(
                    'disallowance_comment',
                    'A reason is required when there is a disallowance (amount claimed exceeds amount recommended).'
                );
            }
        });
    }
}