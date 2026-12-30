<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Evaluation;
use App\Models\FinalBrief;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends Controller
{
    public function index(Request $request)
    {
        $query = Evaluation::with('years.costCentres', 'company');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->query('company_id'));
        }

        return response()->json([
            'data' => $query->orderByDesc('evaluation_date')->get()->map(fn ($e) => $this->transform($e)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $company = Company::findOrFail($data['company_id']);

        $evaluation = DB::transaction(function () use ($data, $company) {
            $evaluation = Evaluation::create([
                'company_id' => $company->getKey(),
                'reference_note' => $data['reference_note'] ?? null,
                'evaluation_date' => $data['evaluation_date'] ?? null,
                'prepared_by' => $data['prepared_by'] ?? null,
            ]);

            $this->syncYears($evaluation, $data['years']);

            return $evaluation;
        });

        return response()->json(['data' => $this->transform($evaluation->load('years.costCentres', 'company'))], 201);
    }

    public function show(Evaluation $evaluation)
    {
        return response()->json(['data' => $this->transform($evaluation->load('years.costCentres', 'company'))]);
    }

    public function update(Request $request, Evaluation $evaluation)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $evaluation) {
            $evaluation->update([
                'reference_note' => $data['reference_note'] ?? null,
                'evaluation_date' => $data['evaluation_date'] ?? null,
                'prepared_by' => $data['prepared_by'] ?? null,
            ]);

            $evaluation->years()->delete(); // cascades to cost centres
            $this->syncYears($evaluation, $data['years']);
        });

        return response()->json(['data' => $this->transform($evaluation->load('years.costCentres', 'company'))]);
    }

    public function destroy(Evaluation $evaluation)
    {
        $evaluation->delete();

        return response()->noContent();
    }

    /**
     * POST /api/evaluations/{evaluation}/push-to-final-briefs
     *
     * "Data from the evaluation is what is used to feed into final brief."
     * For each year in this evaluation, finds-or-creates the matching
     * FinalBrief (by company + year_of_claim) and overwrites its asset
     * cost centre breakdown and disallowance from this evaluation.
     *
     * amount_recommended is set to the evaluation year's grand total.
     * amount_claimed is back-calculated as recommended + disallowance, so
     * that the Final Brief's own computed disallowance (item 5) matches
     * what was determined here.
     */
    public function pushToFinalBriefs(Evaluation $evaluation)
    {
        $evaluation->load('years.costCentres');
        $results = [];

        DB::transaction(function () use ($evaluation, &$results) {
            foreach ($evaluation->years as $year) {
                $recommended = (float) $year->grand_total;
                $disallowance = (float) $year->disallowance_amount;
                $claimed = $recommended + $disallowance;

                $brief = FinalBrief::firstOrNew([
                    'company_id' => $evaluation->company_id,
                    'year_of_claim' => $year->year,
                ]);

                $isNew = ! $brief->exists;

                if ($isNew) {
                    $brief->company_name_snapshot = $evaluation->company->companyName ?? null;
                    $brief->company_address_snapshot = $evaluation->company->companyAddress ?? null;
                    $brief->status = 'draft';
                }

                $brief->amount_recommended = $recommended;
                $brief->amount_claimed = $claimed;
                $brief->disallowance_comment = $year->disallowance_comment;
                $brief->evaluation_report_page = $brief->evaluation_report_page; // left for manual entry
                $brief->save();

                $brief->assetCostCentres()->delete();
                foreach ($year->costCentres as $index => $cc) {
                    $brief->assetCostCentres()->create([
                        'cost_centre_name' => $cc->cost_centre_name,
                        'local_content_value' => $cc->local_content_value,
                        'foreign_content_value' => $cc->foreign_content_value,
                        'sort_order' => $index,
                    ]);
                }

                $results[] = [
                    'year' => $year->year,
                    'finalBriefId' => $brief->id,
                    'created' => $isNew,
                ];
            }
        });

        return response()->json(['data' => $results]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'company_id' => ['required_without:evaluation', 'integer', 'exists:companies,companyId'],
            'reference_note' => ['nullable', 'string'],
            'evaluation_date' => ['nullable', 'date'],
            'prepared_by' => ['nullable', 'string', 'max:255'],

            'years' => ['required', 'array', 'min:1'],
            'years.*.year' => ['required', 'string', 'max:9'],
            'years.*.disallowance_amount' => ['nullable', 'numeric', 'min:0'],
            'years.*.disallowance_comment' => ['nullable', 'string'],
            'years.*.cost_centres' => ['required', 'array', 'min:1'],
            'years.*.cost_centres.*.cost_centre_name' => ['required', 'string', 'max:255'],
            'years.*.cost_centres.*.local_content_value' => ['required', 'numeric', 'min:0'],
            'years.*.cost_centres.*.foreign_content_value' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function syncYears(Evaluation $evaluation, array $years): void
    {
        foreach ($years as $yearIndex => $yearData) {
            $year = $evaluation->years()->create([
                'year' => $yearData['year'],
                'disallowance_amount' => $yearData['disallowance_amount'] ?? 0,
                'disallowance_comment' => $yearData['disallowance_comment'] ?? null,
                'sort_order' => $yearIndex,
            ]);

            foreach ($yearData['cost_centres'] as $ccIndex => $cc) {
                $year->costCentres()->create([
                    'cost_centre_name' => $cc['cost_centre_name'],
                    'local_content_value' => $cc['local_content_value'],
                    'foreign_content_value' => $cc['foreign_content_value'],
                    'sort_order' => $ccIndex,
                ]);
            }
        }
    }

    private function transform(Evaluation $evaluation): array
    {
        return [
            'id' => $evaluation->id,
            'companyId' => $evaluation->company_id,
            'companyName' => optional($evaluation->company)->companyName,
            'referenceNote' => $evaluation->reference_note,
            'evaluationDate' => optional($evaluation->evaluation_date)->format('Y-m-d'),
            'preparedBy' => $evaluation->prepared_by,
            'years' => $evaluation->years->map(fn ($year) => [
                'id' => $year->id,
                'year' => $year->year,
                'disallowanceAmount' => (float) $year->disallowance_amount,
                'disallowanceComment' => $year->disallowance_comment,
                'costCentres' => $year->costCentres->map(fn ($cc) => [
                    'id' => $cc->id,
                    'costCentreName' => $cc->cost_centre_name,
                    'localContentValue' => (float) $cc->local_content_value,
                    'foreignContentValue' => (float) $cc->foreign_content_value,
                    'total' => (float) $cc->total,
                ]),
                'totalLocalContent' => (float) $year->total_local_content,
                'totalForeignContent' => (float) $year->total_foreign_content,
                'grandTotal' => (float) $year->grand_total,
            ]),
        ];
    }
}