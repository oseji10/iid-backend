<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\FinalBrief;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PushEvaluationController extends Controller
{
    /**
     * POST /api/evaluations/{evaluation}/push-to-final-briefs
     *
     * Feeds each year of the evaluation into its final brief. A second push
     * is refused unless `force` is sent, and finalized briefs are never changed.
     */
    public function __invoke(Request $request, Evaluation $evaluation)
    {
        return DB::transaction(function () use ($request, $evaluation) {
            // Locked so that a double click cannot push twice
            $evaluation = Evaluation::with('years.costCentres', 'company')
                ->lockForUpdate()
                ->findOrFail($evaluation->getKey());

            if ($evaluation->pushed_at && ! $request->boolean('force')) {
                $when = Carbon::parse($evaluation->pushed_at)->format('j M Y, g:i a');

                return response()->json([
                    'message' => "This evaluation was already pushed to the final brief on {$when}.",
                    'alreadyPushed' => true,
                ], 409);
            }

            $results = [];

            foreach ($evaluation->years as $year) {
                $brief = FinalBrief::firstOrNew([
                    'company_id' => $evaluation->company_id,
                    'year_of_claim' => $year->year,
                ]);

                $isNew = ! $brief->exists;

                if ($brief->status === 'finalized') {
                    $results[] = ['year' => $year->year, 'finalBriefId' => $brief->id, 'created' => false, 'skipped' => true];
                    continue;
                }

                if ($isNew) {
                    $brief->company_name_snapshot = $evaluation->company->companyName ?? null;
                    $brief->company_address_snapshot = $evaluation->company->companyAddress ?? null;
                    $brief->status = 'draft';
                }

                // Claimed is worked back from the disallowance, so the brief computes the same figure
                $brief->amount_recommended = (float) $year->grand_total;
                $brief->amount_claimed = (float) $year->grand_total + (float) $year->disallowance_amount;
                $brief->disallowance_comment = $year->disallowance_comment;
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

                $results[] = ['year' => $year->year, 'finalBriefId' => $brief->id, 'created' => $isNew, 'skipped' => false];
            }

            if (collect($results)->contains('skipped', false)) {
                $evaluation->forceFill(['pushed_at' => now()])->save();
            }

            return response()->json(['data' => $results]);
        });
    }
}