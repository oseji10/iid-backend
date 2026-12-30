<?php

namespace App\Http\Controllers;

use App\Models\IssuanceLetter;
use App\Models\FinalBrief;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class IssuanceLetterController extends Controller
{
    /**
     * GET /api/final-briefs/{finalBrief}/issuance-letter
     */
    public function show(FinalBrief $finalBrief)
    {
        $letter = $finalBrief->issuanceLetter;

        return response()->json(['data' => $letter ? $this->transform($letter) : null]);
    }

    /**
     * PUT /api/final-briefs/{finalBrief}/issuance-letter
     */
    public function upsert(Request $request, FinalBrief $finalBrief)
    {
        if (! $finalBrief->certificate) {
            return response()->json([
                'message' => 'Create the certificate before drafting the issuance letter — the letter refers to its acceptance reference.',
            ], 422);
        }

        $data = $request->validate([
            'letter_reference' => ['nullable', 'string', 'max:100'],
            'letter_date' => ['nullable', 'date'],
            'cc_name' => ['nullable', 'string', 'max:255'],
            'cc_address' => ['nullable', 'string'],
        ]);

        $letter = IssuanceLetter::updateOrCreate(['final_brief_id' => $finalBrief->id], $data);

        return response()->json(['data' => $this->transform($letter)]);
    }

    /**
     * GET /api/final-briefs/{finalBrief}/issuance-letter/pdf
     */
    public function downloadPdf(FinalBrief $finalBrief)
    {
        $finalBrief->load('company', 'certificate');
        $letter = $finalBrief->issuanceLetter;

        if (! $letter) {
            return response()->json(['message' => 'No issuance letter has been drafted for this brief yet.'], 422);
        }

        $pdf = Pdf::loadView('pdf.issuance_letter', [
            'brief' => $finalBrief,
            'letter' => $letter,
            'certificate' => $finalBrief->certificate,
        ])->setPaper('a4', 'portrait');

        $fileName = 'issuance-letter-' . ($finalBrief->company_name_snapshot ?? 'company') . '-' . $finalBrief->year_of_claim . '.pdf';
        $fileName = preg_replace('/\s+/', '_', $fileName);

        return $pdf->download($fileName);
    }

    private function transform(IssuanceLetter $l): array
    {
        return [
            'id' => $l->id,
            'finalBriefId' => $l->final_brief_id,
            'letterReference' => $l->letter_reference,
            'letterDate' => optional($l->letter_date)->format('Y-m-d'),
            'ccName' => $l->cc_name,
            'ccAddress' => $l->cc_address,
        ];
    }
}