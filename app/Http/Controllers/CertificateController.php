<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\FinalBrief;
use App\Services\AcceptanceReferenceGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function __construct(private AcceptanceReferenceGenerator $referenceGenerator)
    {
    }

    /**
     * GET /api/final-briefs/{finalBrief}/certificate
     */
    public function show(FinalBrief $finalBrief)
    {
        $certificate = $finalBrief->certificate;

        return response()->json([
            'data' => $certificate ? $this->transform($certificate) : null,
        ]);
    }

    /**
     * GET /api/final-briefs/{finalBrief}/certificate/suggestions
     * Item 9: previous investment amount/year/reference, pulled from this
     * company's most recent PRIOR-year certificate (if one exists). The
     * frontend calls this when opening the certificate form for the first
     * time so it can pre-fill those three fields — still editable/overridable.
     */
    public function suggestions(FinalBrief $finalBrief)
    {
        $previousBrief = FinalBrief::where('company_id', $finalBrief->company_id)
            ->where('id', '!=', $finalBrief->id)
            ->where('year_of_claim', '<', $finalBrief->year_of_claim)
            ->orderByDesc('year_of_claim')
            ->with('certificate')
            ->first();

        $previousCertificate = $previousBrief?->certificate;

        return response()->json([
            'data' => [
                'previousInvestmentYear' => $previousBrief?->year_of_claim,
                'previousAcceptanceReference' => $previousCertificate?->iid_no,
                'previousInvestmentAmount' => $previousCertificate
                    ? (float) $previousCertificate->total_investment_to_date
                    : null,
            ],
        ]);
    }

    /**
     * PUT /api/final-briefs/{finalBrief}/certificate
     * Upsert. On first creation (no iid_no yet), an acceptance reference is
     * auto-generated (item 8) — it's never silently regenerated on later
     * edits, since re-issuing a number would waste a sequence slot. Use
     * the explicit regenerateReference() endpoint if a correction is
     * genuinely needed.
     */
    public function upsert(Request $request, FinalBrief $finalBrief)
    {
        $data = $request->validate([
            // iid_no intentionally NOT accepted here — see regenerateReference().
            // date_of_issue intentionally NOT accepted here — item 6, disabled for now.
            'address_and_location' => ['nullable', 'string'],
            'nigerian_equity_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'foreign_equity_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'local_loans_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'foreign_loans_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'previous_investment_year' => ['nullable', 'string', 'max:9'],
            'previous_acceptance_reference' => ['nullable', 'string', 'max:100'],
            'previous_investment_amount' => ['nullable', 'numeric', 'min:0'],
            // total_investment_to_date intentionally NOT accepted — always computed (item 10).
        ]);

        $certificate = Certificate::firstOrNew(['final_brief_id' => $finalBrief->id]);
        $isNew = ! $certificate->exists;

        $certificate->fill($data);
        $certificate->save();

        if ($isNew && empty($certificate->iid_no)) {
            $certificate->iid_no = $this->referenceGenerator->generate($finalBrief->company);
            $certificate->save();
        }

        return response()->json(['data' => $this->transform($certificate->fresh())]);
    }

    /**
     * POST /api/final-briefs/{finalBrief}/certificate/regenerate-reference
     * Explicit, deliberate re-issue of the acceptance reference — burns a
     * new sequence number, so this is a separate action from the normal
     * save flow rather than something that happens implicitly.
     */
    public function regenerateReference(FinalBrief $finalBrief)
    {
        $certificate = $finalBrief->certificate;

        if (! $certificate) {
            return response()->json(['message' => 'Create the certificate before generating a reference.'], 422);
        }

        $certificate->iid_no = $this->referenceGenerator->generate($finalBrief->company);
        $certificate->save();

        return response()->json(['data' => $this->transform($certificate->fresh())]);
    }

    /**
     * GET /api/final-briefs/{finalBrief}/certificate/pdf
     */
    public function downloadPdf(FinalBrief $finalBrief)
    {
        $finalBrief->load('assetCostCentres', 'company');
        $certificate = $finalBrief->certificate ?? new Certificate(['final_brief_id' => $finalBrief->id]);

        $pdf = Pdf::loadView('pdf.certificate', [
            'brief' => $finalBrief,
            'certificate' => $certificate,
        ])->setPaper('letter', 'portrait');

        $fileName = 'certificate-' . ($finalBrief->company_name_snapshot ?? 'company') . '-' . $finalBrief->year_of_claim . '.pdf';
        $fileName = preg_replace('/\s+/', '_', $fileName);

        return $pdf->download($fileName);
    }

    private function transform(Certificate $c): array
    {
        return [
            'id' => $c->id,
            'finalBriefId' => $c->final_brief_id,
            'iidNo' => $c->iid_no,
            'dateOfIssue' => optional($c->date_of_issue)->format('Y-m-d'),
            'addressAndLocation' => $c->address_and_location,
            'nigerianEquityPercent' => $c->nigerian_equity_percent !== null ? (float) $c->nigerian_equity_percent : null,
            'foreignEquityPercent' => $c->foreign_equity_percent !== null ? (float) $c->foreign_equity_percent : null,
            'localLoansPercent' => $c->local_loans_percent !== null ? (float) $c->local_loans_percent : null,
            'foreignLoansPercent' => $c->foreign_loans_percent !== null ? (float) $c->foreign_loans_percent : null,
            'previousInvestmentYear' => $c->previous_investment_year,
            'previousAcceptanceReference' => $c->previous_acceptance_reference,
            'previousInvestmentAmount' => $c->previous_investment_amount !== null ? (float) $c->previous_investment_amount : null,
            'totalInvestmentToDate' => $c->total_investment_to_date !== null ? (float) $c->total_investment_to_date : null,
        ];
    }
}