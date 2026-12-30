<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFinalBriefRequest;
use App\Http\Requests\UpdateFinalBriefRequest;
use App\Http\Resources\FinalBriefResource;
use App\Models\Company;
use App\Models\FinalBrief;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinalBriefController extends Controller
{
    public function index(Request $request)
    {
        $query = FinalBrief::with('assetCostCentres', 'company', 'certificate');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->query('company_id'));
        }

        $briefs = $query->orderByDesc('year_of_claim')->get();

        return FinalBriefResource::collection($briefs);
    }

    public function store(StoreFinalBriefRequest $request)
    {
        $data = $request->validated();
        $company = Company::findOrFail($data['company_id']);

        $brief = DB::transaction(function () use ($data, $company) {
            $brief = FinalBrief::create([
                ...collect($data)->except('asset_cost_centres')->toArray(),
                'company_name_snapshot' => $company->companyName ?? null,
                'company_address_snapshot' => $company->companyAddress ?? null,
            ]);

            $this->syncAssetCostCentres($brief, $data['asset_cost_centres']);

            return $brief;
        });

        return new FinalBriefResource($brief->load('assetCostCentres', 'company', 'certificate'));
    }

    public function show(FinalBrief $finalBrief)
    {
        return new FinalBriefResource($finalBrief->load('assetCostCentres', 'company', 'certificate'));
    }

    public function update(UpdateFinalBriefRequest $request, FinalBrief $finalBrief)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $finalBrief) {
            $finalBrief->update(collect($data)->except('asset_cost_centres')->toArray());

            if (array_key_exists('asset_cost_centres', $data)) {
                $finalBrief->assetCostCentres()->delete();
                $this->syncAssetCostCentres($finalBrief, $data['asset_cost_centres']);
            }
        });

        return new FinalBriefResource($finalBrief->load('assetCostCentres', 'company', 'certificate'));
    }

    public function destroy(FinalBrief $finalBrief)
    {
        $finalBrief->delete();

        return response()->noContent();
    }

    public function downloadPdf(FinalBrief $finalBrief)
    {
        $finalBrief->load('assetCostCentres', 'company');

        $pdf = Pdf::loadView('pdf.final_brief', ['brief' => $finalBrief])
            ->setPaper('a4', 'portrait');

        $fileName = 'final-brief-' . ($finalBrief->company_name_snapshot ?? 'company') . '-' . $finalBrief->year_of_claim . '.pdf';
        $fileName = preg_replace('/\s+/', '_', $fileName);

        return $pdf->download($fileName);
    }

    private function syncAssetCostCentres(FinalBrief $brief, array $rows): void
    {
        foreach ($rows as $index => $row) {
            $brief->assetCostCentres()->create([
                'cost_centre_name' => $row['cost_centre_name'],
                'local_content_value' => $row['local_content_value'],
                'foreign_content_value' => $row['foreign_content_value'],
                'sort_order' => $index,
            ]);
        }
    }
}