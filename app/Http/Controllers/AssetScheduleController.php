<?php

namespace App\Http\Controllers;

use App\Models\AssetSchedule;
use App\Models\AssetScheduleItem;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssetScheduleController extends Controller
{
    /**
     * GET /api/asset-schedules?company_id=1
     */
    public function index(Request $request)
    {
        $query = AssetSchedule::with('items', 'company');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->query('company_id'));
        }

        return response()->json([
            'data' => $query->orderByDesc('year_of_claim')->get()->map(fn ($s) => $this->transform($s)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $company = Company::findOrFail($data['company_id']);

        $schedule = DB::transaction(function () use ($data, $company) {
            $schedule = AssetSchedule::create(
                ['company_id' => $company->getKey()] + $this->scheduleFields($data)
            );

            $this->syncItems($schedule, $data['items']);

            return $schedule;
        });

        return response()->json(['data' => $this->transform($schedule->load('items', 'company'))], 201);
    }

    public function show(AssetSchedule $assetSchedule)
    {
        return response()->json(['data' => $this->transform($assetSchedule->load('items', 'company'))]);
    }

    public function update(Request $request, AssetSchedule $assetSchedule)
    {
        $data = $this->validated($request, $assetSchedule);

        DB::transaction(function () use ($data, $assetSchedule) {
            $assetSchedule->update($this->scheduleFields($data));

            $assetSchedule->items()->delete();
            $this->syncItems($assetSchedule, $data['items']);
        });

        return response()->json(['data' => $this->transform($assetSchedule->load('items', 'company'))]);
    }

    public function destroy(AssetSchedule $assetSchedule)
    {
        $assetSchedule->delete();

        return response()->noContent();
    }

    /**
     * GET /api/asset-schedules/{assetSchedule}/pdf
     */
    public function downloadPdf(AssetSchedule $assetSchedule)
    {
        $assetSchedule->load('items', 'company');

        $pdf = Pdf::loadView('pdf.asset_schedule', [
            'schedule' => $assetSchedule,
        ])->setPaper('a4', 'landscape');

        $fileName = 'asset-schedule-' . ($assetSchedule->company->companyName ?? 'company') . '-' . $assetSchedule->year_of_claim . '.pdf';
        $fileName = preg_replace('/\s+/', '_', $fileName);

        return $pdf->download($fileName);
    }

    /**
     * GET /api/asset-schedules/{assetSchedule}/evaluation-draft
     *
     * Builds a draft Evaluation payload (matching EvaluationFormData on the
     * frontend) from this asset schedule's items. Every category is present,
     * each item's amount_approved goes to Local or Foreign content by its
     * 'source', and nothing is saved.
     */
    public function evaluationDraft(AssetSchedule $assetSchedule)
    {
        $assetSchedule->load('items');

        // The templates' four cost centres, always present and in order
        $costCentres = [];
        foreach (AssetScheduleItem::COST_CENTRES as $name) {
            $costCentres[$name] = [
                'costCentreName' => $name,
                'localContentValue' => 0.0,
                'foreignContentValue' => 0.0,
            ];
        }

        foreach ($assetSchedule->items as $item) {
            $key = AssetScheduleItem::COST_CENTRES[$item->category] ?? ($item->category ?: 'Uncategorized');

            // Bucket anything unrecognised separately rather than dropping the amount
            $costCentres[$key] ??= [
                'costCentreName' => $key,
                'localContentValue' => 0.0,
                'foreignContentValue' => 0.0,
            ];

            $field = $item->source === 'Foreign' ? 'foreignContentValue' : 'localContentValue';
            $costCentres[$key][$field] += (float) $item->amount_approved;
        }

        return response()->json([
            'data' => [
                'companyId' => $assetSchedule->company_id,
                'referenceNote' => null,
                'evaluationDate' => null,
                'preparedBy' => null,
                'years' => [
                    [
                        'year' => $assetSchedule->year_of_claim,
                        'disallowanceAmount' => (float) $assetSchedule->total_disallowance,
                        'disallowanceComment' => null,
                        'costCentres' => array_values($costCentres),
                    ],
                ],
            ],
        ]);
    }

    private function validated(Request $request, ?AssetSchedule $existing = null): array
    {
        $companyIdRule = $existing ? ['sometimes', 'integer', 'exists:companies,companyId'] : ['required', 'integer', 'exists:companies,companyId'];

        $rules = [
            'company_id' => $companyIdRule,
            'year_of_claim' => ['required', 'string', 'max:9'],
            'date_of_inspection' => ['nullable', 'date'],
            'nice_no' => ['nullable', 'string', 'max:100'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date'],
            'nature_of_business' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.category' => ['required', 'string', Rule::in(AssetScheduleItem::CATEGORIES)],
            'items.*.source' => ['nullable', Rule::in(['Local', 'Foreign'])],
            'items.*.description' => ['required', 'string'],
            'items.*.amount_claimed' => ['required', 'numeric', 'min:0'],
            'items.*.amount_approved' => ['required', 'numeric', 'min:0'],
            'items.*.disallowance' => ['nullable', 'numeric', 'min:0'],
            'items.*.remark' => ['nullable', 'string'],
        ];

        // The allowed types and classes depend on what each row has selected
        foreach ((array) $request->input('items', []) as $i => $item) {
            $types = AssetScheduleItem::TAXONOMY[$item['category'] ?? ''] ?? [];
            $classes = $types[$item['expenditure_type'] ?? ''] ?? [];

            $rules["items.$i.expenditure_type"] = ['required', Rule::in(array_keys($types))];
            $rules["items.$i.asset_class"] = $classes ? ['required', Rule::in($classes)] : ['exclude'];
        }

        return $request->validate($rules);
    }

    private function scheduleFields(array $data): array
    {
        return [
            'year_of_claim' => $data['year_of_claim'],
            'date_of_inspection' => $data['date_of_inspection'] ?? null,
            'nice_no' => $data['nice_no'] ?? null,
            'period_from' => $data['period_from'] ?? null,
            'period_to' => $data['period_to'] ?? null,
            'nature_of_business' => $data['nature_of_business'] ?? null,
        ];
    }

    private function syncItems(AssetSchedule $schedule, array $items): void
    {
        foreach (array_values($items) as $index => $item) {
            $schedule->items()->create([
                'category' => $item['category'],
                'expenditure_type' => $item['expenditure_type'],
                'asset_class' => $item['asset_class'] ?? null,
                'source' => $item['source'] ?? 'Local',
                'description' => $item['description'],
                'amount_claimed' => $item['amount_claimed'],
                'amount_approved' => $item['amount_approved'],
                'disallowance' => $item['disallowance'] ?? 0,
                'remark' => $item['remark'] ?? null,
                'sort_order' => $index,
            ]);
        }
    }

    private function transform(AssetSchedule $s): array
    {
        // Surface whether a Final Brief already exists for this same
        // company + year, so the UI can guide "next step" navigation.
        $finalBrief = $s->matchingFinalBrief();

        return [
            'id' => $s->id,
            'companyId' => $s->company_id,
            'companyName' => optional($s->company)->companyName,
            'yearOfClaim' => $s->year_of_claim,
            'dateOfInspection' => optional($s->date_of_inspection)->format('Y-m-d'),
            'niceNo' => $s->nice_no,
            'periodFrom' => optional($s->period_from)->format('Y-m'),
            'periodTo' => optional($s->period_to)->format('Y-m'),
            'natureOfBusiness' => $s->nature_of_business,
            'items' => $s->items->map(fn ($i) => [
                'id' => $i->id,
                'category' => $i->category,
                'expenditureType' => $i->expenditure_type,
                'assetClass' => $i->asset_class,
                'source' => $i->source,
                'description' => $i->description,
                'amountClaimed' => (float) $i->amount_claimed,
                'amountApproved' => (float) $i->amount_approved,
                'disallowance' => (float) $i->disallowance,
                'remark' => $i->remark,
            ]),
            'totalClaimed' => (float) $s->total_claimed,
            'totalApproved' => (float) $s->total_approved,
            'totalDisallowance' => (float) $s->total_disallowance,
            'finalBriefExists' => (bool) $finalBrief,
            'finalBriefId' => $finalBrief?->id,
        ];
    }
}