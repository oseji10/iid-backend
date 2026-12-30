<?php

namespace App\Services;

use App\Models\ApplicationSequence;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

class AcceptanceReferenceGenerator
{
    /**
     * Generates the next acceptance reference for a company, in the form
     * C.{globalApplicationNumber}-{companyFileNumber}.{companySerial}
     * e.g. C.125734-1473.45
     *
     * Both counters (the global application number and the company's own
     * serial) are incremented atomically, so this is safe to call
     * concurrently without handing out duplicate references.
     */
    public function generate(Company $company): string
    {
        if (empty($company->file_number)) {
            throw new \RuntimeException(
                "Company #{$company->getKey()} has no file number yet — assign one before generating an acceptance reference."
            );
        }

        return DB::transaction(function () use ($company) {
            $applicationNumber = ApplicationSequence::next('global_application_number');

            // Lock the company row so two concurrent requests for the same
            // company can't both grab the same serial number. Uses the
            // model's own primary key, whatever it's named in your schema.
            $locked = Company::whereKey($company->getKey())->lockForUpdate()->first();
            $locked->increment('certificate_serial_counter');
            $serial = $locked->fresh()->certificate_serial_counter;

            return "C.{$applicationNumber}-{$company->file_number}.{$serial}";
        });
    }
}