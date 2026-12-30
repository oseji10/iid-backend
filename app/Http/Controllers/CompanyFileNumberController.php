<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyFileNumberController extends Controller
{
    /**
     * POST /api/companies/{company}/file-number
     * Assigns a file number to a company that doesn't have one yet.
     * Pass { "file_number": "1473" } to set a specific value (e.g.
     * migrating in a company's existing paper-file number), or omit the
     * body entirely to auto-generate the next sequential one.
     */
    public function store(Request $request, Company $company)
    {
        if (! empty($company->file_number)) {
            return response()->json([
                'message' => 'This company already has a file number.',
                'data' => ['fileNumber' => $company->file_number],
            ], 422);
        }

        $data = $request->validate([
            'file_number' => ['nullable', 'string', 'max:50', 'unique:companies,file_number'],
        ]);

        $fileNumber = $data['file_number'] ?? $this->nextSequentialFileNumber();

        $company->update(['file_number' => $fileNumber]);

        return response()->json(['data' => ['fileNumber' => $company->file_number]]);
    }

    /**
     * Simple "highest existing numeric file number + 1" generator. Adjust
     * the starting point below to match wherever your paper filing system
     * currently is, if this is being introduced mid-way.
     */
    private function nextSequentialFileNumber(): string
    {
        return DB::transaction(function () {
            $max = Company::whereNotNull('file_number')
                ->get()
                ->map(fn ($c) => (int) preg_replace('/\D/', '', $c->file_number))
                ->max();

            $next = ($max ?: 10000) + 1;

            // Guard against a collision if numbers were entered manually
            // with gaps/non-sequential values.
            while (Company::where('file_number', (string) $next)->exists()) {
                $next++;
            }

            return (string) $next;
        });
    }
}