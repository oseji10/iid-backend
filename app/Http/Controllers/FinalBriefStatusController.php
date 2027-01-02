<?php

namespace App\Http\Controllers;

use App\Models\FinalBrief;
use Illuminate\Http\Request;

class FinalBriefStatusController extends Controller
{
    public function __invoke(Request $request, FinalBrief $finalBrief)
    {
        $data = $request->validate(['status' => 'required|in:draft,finalized']);

        $finalBrief->update($data);

        return response()->json(['data' => ['id' => $finalBrief->id, 'status' => $finalBrief->status]]);
    }
}