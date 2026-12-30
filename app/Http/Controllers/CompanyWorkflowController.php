<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;

class CompanyWorkflowController extends Controller
{
    public function status(Company $company): JsonResponse
    {
        return response()->json([
            'data' => [
                'hasFileNumber'    => ! empty($company->file_number),
                'hasAssetSchedule' => $company->assetSchedules()->exists(),
                'hasEvaluation'    => $company->evaluations()->exists(),
                'hasFinalBrief'    => $company->finalBriefs()->exists(),
            ],
        ]);
    }
}