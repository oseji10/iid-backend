<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use Barryvdh\DomPDF\Facade\Pdf;

class EvaluationPdfController extends Controller
{
    public function __invoke(Evaluation $evaluation)
    {
        $evaluation->load('years.costCentres', 'company');

        $pdf = Pdf::loadView('pdf.evaluation', ['evaluation' => $evaluation])->setPaper('a4', 'portrait');

        $fileName = 'evaluation-' . ($evaluation->company->companyName ?? 'company') . '.pdf';

        return $pdf->download(preg_replace('/\s+/', '_', $fileName));
    }
}