<?php

namespace Database\Seeders;

use App\Http\Controllers\EvaluationController;
use App\Models\AssetSchedule;
use App\Models\AssetScheduleItem;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Departments;
use App\Models\Evaluation;
use App\Models\FinalBrief;
use App\Models\InspectionExtract;
use App\Models\InspectionExtractItems;
use App\Models\Items;
use App\Models\Officers;
use App\Models\Role;
use App\Models\User;
use App\Services\AcceptanceReferenceGenerator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Invented records for trying the app out: every company name ends in "(Sample)".
 * Records that already exist are left alone, so it can be run again.
 */
class DemoDataSeeder extends Seeder
{
    // How far each company has got: 0 registered, 1 file number, 2 asset schedule,
    // 3 evaluation, 4 final brief, 5 certificate
    private const COMPANIES = [
        ['name' => 'Kano Cotton Weavers Ltd', 'business' => 'Textiles', 'city' => 'Kano', 'lga' => 'Nassarawa', 'state' => 'Kano', 'stage' => 5, 'year' => '2023', 'scale' => 420,
            'products' => ['Printed cotton', 'Uniform fabric'], 'raw' => ['Synthetic dyes', '40 tonnes', 'Raw cotton', '900 tonnes'], 'machines' => ['Weaving looms' => 'China', 'Dyeing line' => 'India']],
        ['name' => 'Ikeja Carton and Print Ltd', 'business' => 'Packaging', 'city' => 'Ikeja', 'lga' => 'Ikeja', 'state' => 'Lagos', 'stage' => 5, 'year' => '2024', 'scale' => 310,
            'products' => ['Corrugated cartons', 'Labels'], 'raw' => ['Kraft liner', '1,200 tonnes', 'Recycled paper', '2,500 tonnes'], 'machines' => ['Corrugator' => 'Germany', 'Flexo printer' => 'Italy']],
        ['name' => 'Ogun Valley Cement Products Ltd', 'business' => 'Building materials', 'city' => 'Abeokuta', 'lga' => 'Abeokuta South', 'state' => 'Ogun', 'stage' => 4, 'year' => '2024', 'scale' => 980,
            'products' => ['Paving stones', 'Concrete blocks'], 'raw' => ['Admixtures', '60 tonnes', 'Limestone', '18,000 tonnes'], 'machines' => ['Block press' => 'Turkey', 'Batching plant' => 'China']],
        ['name' => 'Benue Harvest Foods Ltd', 'business' => 'Food processing', 'city' => 'Makurdi', 'lga' => 'Makurdi', 'state' => 'Benue', 'stage' => 3, 'year' => '2024', 'scale' => 150,
            'products' => ['Fruit juice', 'Yam flour'], 'raw' => ['Aseptic cartons', '3 million units', 'Oranges', '4,000 tonnes'], 'machines' => ['Juice extractor' => 'Italy', 'Flour mill' => 'Nigeria']],
        ['name' => 'Aba Leather Works Ltd', 'business' => 'Leather and footwear', 'city' => 'Aba', 'lga' => 'Aba South', 'state' => 'Abia', 'stage' => 2, 'year' => '2025', 'scale' => 85,
            'products' => ['Safety boots', 'Leather belts'], 'raw' => ['Rubber soles', '90,000 pairs', 'Cattle hides', '300 tonnes'], 'machines' => ['Sole press' => 'Brazil', 'Stitching machines' => 'China']],
        ['name' => 'Jos Plateau Minerals Ltd', 'business' => 'Solid minerals', 'city' => 'Jos', 'lga' => 'Jos North', 'state' => 'Plateau', 'stage' => 1, 'year' => '2025', 'scale' => 260,
            'products' => ['Tin concentrate', 'Kaolin'], 'raw' => ['Flotation chemicals', '25 tonnes', 'Tin ore', '6,000 tonnes'], 'machines' => ['Jaw crusher' => 'South Africa', 'Magnetic separator' => 'China']],
        ['name' => 'Port Harcourt Plastics Ltd', 'business' => 'Plastics', 'city' => 'Port Harcourt', 'lga' => 'Port Harcourt', 'state' => 'Rivers', 'stage' => 0, 'year' => '2025', 'scale' => 190,
            'products' => ['Water tanks', 'PVC pipes'], 'raw' => ['Polymer resin', '3,000 tonnes', 'Recycled plastic', '700 tonnes'], 'machines' => ['Extruder' => 'Austria', 'Rotomoulder' => 'India']],
        ['name' => 'Kaduna Pharma Supplies Ltd', 'business' => 'Pharmaceuticals', 'city' => 'Kaduna', 'lga' => 'Kaduna North', 'state' => 'Kaduna', 'stage' => 0, 'year' => '2025', 'scale' => 540,
            'products' => ['Oral rehydration salts', 'Paracetamol tablets'], 'raw' => ['Active ingredients', '80 tonnes', 'Corn starch', '120 tonnes'], 'machines' => ['Tablet press' => 'India', 'Blister packer' => 'Germany']],
    ];

    // Data bank items: category => [description, brand, type, model, year, value in naira]
    private const ITEMS = [
        'Machinery' => [
            ['Automatic weaving loom', 'Sample Loomtech', 'Air jet', 'AJ-190', '2022', '48000000'],
            ['Hydraulic block making press', 'Sample Betonix', 'Stationary', 'BX-900', '2023', '96500000'],
            ['Tablet press, 35 stations', 'Sample Pharmapress', 'Rotary', 'RP-35', '2024', '61200000'],
        ],
        'Power generation' => [
            ['Diesel generator, 500 kVA', 'Sample Voltra', 'Standby', 'VD-500', '2023', '72000000'],
            ['Gas generator, 1 MVA', 'Sample Voltra', 'Continuous', 'VG-1000', '2024', '185000000'],
        ],
        'Vehicles' => [
            ['Forklift, 3 tonnes', 'Sample Liftway', 'Diesel', 'L30', '2022', '31500000'],
            ['Delivery truck, 10 tonnes', 'Sample Haulmax', 'Flatbed', 'H10', '2024', '68000000'],
        ],
        'Building and site' => [
            ['Steel frame warehouse, 1,000 sqm', null, 'Prefabricated', null, '2023', '142000000'],
        ],
    ];

    // Roles showing how the department's work can be split up
    private const ROLES = [
        'inspection-officer' => ['Inspection officer', 'Records inspections and asset schedules.',
            ['companies.manage', 'items.view', 'extracts.manage', 'asset-schedules.manage']],
        'evaluation-officer' => ['Evaluation officer', 'Assesses claims and prepares final briefs.',
            ['asset-schedules.view', 'evaluations.manage', 'final-briefs.manage']],
        'certificate-officer' => ['Certificate officer', 'Issues certificates and letters.',
            ['final-briefs.view', 'certificates.manage']],
        'viewer' => ['Viewer', 'Sees every record and changes nothing.',
            ['items.view', 'extracts.view', 'asset-schedules.view', 'evaluations.view', 'final-briefs.view', 'certificates.view']],
    ];

    // MySQL's error for a foreign key that points at a missing row
    private const MISSING_PARENT = 1452;

    private bool $scheduleTwoWorks = true;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Sample data skipped: APP_ENV is production.');

            return;
        }

        // All of it goes in, or none
        DB::transaction(function () {
            $this->roles();
            $this->users();
            $this->officers();
            $this->dataBank();

            foreach (self::COMPANIES as $i => $sample) {
                $this->company($i, $sample);
            }
        });
    }

    private function roles(): void
    {
        foreach (self::ROLES as $slug => [$name, $description, $permissions]) {
            // A role of the same name may have been made on the Roles page
            if (Role::where('slug', $slug)->orWhere('name', $name)->exists()) {
                continue;
            }

            Role::create([
                'slug' => $slug,
                'name' => $name,
                'description' => $description,
                'permissions' => Role::normalise($permissions),
            ]);
        }
    }

    private function users(): void
    {
        $password = config('super_admin.demo_password');

        if (! is_string($password) || strlen($password) < 8) {
            $this->command?->warn('Sample users skipped: DEMO_USER_PASSWORD in .env needs at least 8 characters.');

            return;
        }

        $people = [
            'Sample Inspector' => 'inspection-officer',
            'Sample Evaluator' => 'evaluation-officer',
            'Sample Certifier' => 'certificate-officer',
            'Sample Viewer' => 'viewer',
        ];

        foreach ($people as $name => $slug) {
            $role = Role::where('slug', $slug)->orWhere('name', self::ROLES[$slug][0])->first();

            User::firstOrCreate(
                ['email' => str_replace(' ', '.', strtolower($name)) . '@example.com'],
                ['name' => $name, 'password' => $password, 'role' => $role->slug]
            );
        }
    }

    private function officers(): void
    {
        foreach (['Inspection' => 'Sample Inspector', 'Evaluation' => 'Sample Evaluator'] as $department => $officer) {
            $record = Departments::firstOrCreate(['departmentName' => $department]);

            Officers::firstOrCreate(
                ['officerName' => $officer],
                ['designation' => "{$department} officer", 'departmentId' => $record->departmentId]
            );
        }
    }

    private function dataBank(): void
    {
        foreach (self::ITEMS as $category => $items) {
            $record = Category::firstOrCreate(['categoryName' => $category]);

            foreach ($items as [$description, $brand, $type, $model, $year, $value]) {
                Items::firstOrCreate(
                    ['description' => $description, 'source' => 'Sample data'],
                    ['categoryId' => $record->categoryId] + compact('brand', 'type', 'model', 'year', 'value')
                );
            }
        }
    }

    private function company(int $i, array $sample): void
    {
        $name = $sample['name'] . ' (Sample)';

        if (Company::where('companyName', $name)->exists()) {
            return;
        }

        $company = Company::create([
            'companyName' => $name,
            'natureOfBusiness' => $sample['business'],
            'companyEmail' => "sample{$i}@example.com",
            'companyPhone' => '0800000000' . $i,
            'companyAddress' => ($i + 1) . ' Sample Industrial Road',
            'companyCity' => $sample['city'],
            'LGA' => $sample['lga'],
            'state' => $sample['state'],
            'TIN' => '00000000-000' . $i,
            'onStockExchange' => $i % 4 === 0 ? 'Yes' : 'No',
            'dateListedOnSE' => $i % 4 === 0 ? '2015-06-01' : null,
            'dateOfIncorporation' => (2001 + $i) . '-03-15',
            'status' => 'active',
        ]);

        // The original migrations tie these tables to `company`, not `companies`.
        // Where that was never corrected, no company can have Schedule II details.
        if ($this->scheduleTwoWorks) {
            try {
                $this->scheduleTwo($company, $sample);
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? null) !== self::MISSING_PARENT) {
                    throw $e;
                }

                $this->scheduleTwoWorks = false;
                $this->command?->warn('Schedule II details skipped: ' . $e->errorInfo[2]);
            }
        }

        if ($sample['stage'] >= 1) {
            $company->update(['file_number' => $this->nextFileNumber()]);
            $this->extract($company, $sample);
        }

        $schedule = $sample['stage'] >= 2 ? $this->assetSchedule($company, $sample) : null;
        $evaluation = $sample['stage'] >= 3 ? $this->evaluation($company, $schedule) : null;

        if ($sample['stage'] >= 4) {
            $this->finalBrief($company, $schedule, $evaluation, $sample['stage'] >= 5);
        }
    }

    private function scheduleTwo(Company $company, array $sample): void
    {
        $turnover = $sample['scale'] * 6_000_000;
        $foreign = $sample['scale'] > 300 ? 40 : 0;
        $period = $sample['year'] - 1;

        $this->add($company->financialDetails(), [
            'shareholders' => 'Sample Holdings Ltd, Sample Investors Ltd',
            'foreignEquity' => (string) $foreign,
            'nigerianEquity' => (string) (100 - $foreign),
            'financialPeriod' => "January to December {$period}",
            'turnOverPreviousYear' => (string) $turnover,
            'operatingProfitBeforeTax' => (string) ($turnover * 0.15),
            'operatingProfitAfterTax' => (string) ($turnover * 0.105),
            'VAT' => (string) ($turnover * 0.075),
            'companyTax' => (string) ($turnover * 0.045),
            'exciseDuty' => '0',
            'initialInvestment' => (string) ($turnover * 0.5),
            'totalFAIFinancialStatement' => (string) ($turnover * 0.4),
            'totalFAIAcceptanceCertificate' => (string) ($turnover * 0.3),
        ]);
        $this->add($company->staffing(), [
            'staffStrength' => (string) (12 + $sample['scale']),
            'directorExpatriate' => $foreign ? 1 : 0,
            'directorNigerian' => $foreign ? 3 : 4,
            'managementExpatriate' => $foreign ? 2 : 0,
            'managementNigerian' => $foreign ? 6 : 8,
            'otherStaffSkilled' => (int) ($sample['scale'] * 0.4),
            'otherStaffUnskilled' => (int) ($sample['scale'] * 0.6),
        ]);
        $this->add($company->productionDetails(), [
            'dateProductionStarted' => '2010-01-15',
            'productsAndServices' => implode(', ', $sample['products']),
            'prductsAndServices' => implode(', ', $sample['products']), // spelt this way in the migration
            'designedInstalledCapacity' => number_format($sample['scale'] * 50) . ' tonnes a year',
            'operatingCapacity' => '65%',
            'percentageForExport' => '10',
        ]);
        $this->add($company->energyRequirements(), [
            'averageEnergyConsumptionPerDay' => number_format($sample['scale'] * 20) . ' kWh',
            'percentageContributionByDisco' => '45',
            'percentageContributionByGenerator' => '50',
            'percentageContributionByOthers' => '5',
            'quantityOfDieselUtilized' => number_format($sample['scale'] * 4) . ' litres a day',
            'quantityOfGasUtilized' => '0',
        ]);
        $this->add($company->rawMaterials(), array_combine(
            ['foreignItem', 'foreignItemQuantity', 'localItem', 'localItemQuantity'],
            $sample['raw']
        ));

        foreach ($sample['products'] as $product) {
            $this->add($company->products(), ['productName' => $product]);
        }

        foreach ($sample['machines'] as $machine => $source) {
            $this->add($company->machineryAndEquipment(), ['equipmentName' => $machine, 'sourceOfMachinery' => $source]);
        }

        $this->add($company->services(), ['serviceName' => "{$sample['business']} supply"]);
        $this->add($company->factoryLocations(), ['locationName' => "{$sample['city']} factory", 'status' => 'active']);
        $this->add($company->socialMedia(), ['socialMediaName' => 'Website', 'url' => 'https://example.com', 'status' => 'active']);
        $this->add($company->contactPersons(), [
            'staffName' => 'Sample Contact',
            'designation' => 'Company secretary',
            'phoneNumber' => $company->companyPhone,
            'email' => $company->companyEmail,
            'status' => 'active',
            'isContactPerson' => 'Yes',
        ]);
        $this->add($company->environmentalImpactAssessment(), [
            'typeOfAssessment' => 'Environmental audit',
            'degreeOfAbatementOrRemediation' => 'Compliant',
        ]);
        $this->add($company->investment(), [
            'FDI' => (string) ($turnover * $foreign / 200),
            'foreign' => '0',
        ]);
        $this->add($company->foreignCurrencyUsage(), [
            'importedItemName' => $sample['raw'][0],
            'FX' => (string) ($sample['scale'] * 1000),
            'currencyType' => 'USD',
        ]);
    }

    /** Leaves out columns this database does not have. */
    private function add(Relation $relation, array $values): void
    {
        $columns = Schema::getColumnListing($relation->getRelated()->getTable());

        $relation->getRelated()->newInstance()
            ->forceFill(array_intersect_key(
                $values + [$relation->getForeignKeyName() => $relation->getParentKey()],
                array_flip($columns)
            ))
            ->save();
    }

    private function extract(Company $company, array $sample): void
    {
        $extract = InspectionExtract::create([
            'companyName' => $company->companyName,
            'fileNumber' => $company->file_number,
            'natureOfBusiness' => $company->natureOfBusiness,
        ]);

        foreach ($sample['machines'] as $machine => $country) {
            $fob = $sample['scale'] * 150;
            $cif = $fob * 1.12;

            InspectionExtractItems::create([
                'extractId' => $extract->extractId,
                'description' => $machine,
                'year' => (string) ($sample['year'] - 1),
                'countryOfOrigin' => $country,
                'costFob' => (string) $fob,
                'costCif' => (string) $cif,
                'currency' => 'USD',
                'exchangeRate' => '1500',
                'nairaValue' => (string) ($cif * 1500),
                'source' => 'Sample data',
            ]);
        }
    }

    private function assetSchedule(Company $company, array $sample): AssetSchedule
    {
        $year = $sample['year'];
        $schedule = $company->assetSchedules()->create([
            'year_of_claim' => $year,
            'date_of_inspection' => "{$year}-09-18",
            'nice_no' => "SAMPLE/{$year}/{$company->file_number}",
            'period_from' => "{$year}-01-01",
            'period_to' => "{$year}-12-31",
            'nature_of_business' => $company->natureOfBusiness,
        ]);

        // Category, where it was bought, what it is, share of the claim, part approved
        $rows = [
            ['BUILDING & SITE DEV', 'Local', 'Factory building extension', 0.30, 1],
            ['MACHINERY & EQUIP', 'Foreign', array_key_first($sample['machines']), 0.45, 0.9],
            ['INSTALLATION', 'Local', 'Installation and wiring', 0.10, 1],
            ['MISC. VEHICLES, ETC.', 'Local', 'Delivery truck', 0.15, 0.8],
        ];

        foreach ($rows as $order => [$category, $location, $description, $share, $approved]) {
            $claimed = round($sample['scale'] * 1_000_000 * $share, 2);

            $schedule->items()->create([
                'category' => $category,
                'location' => $location,
                'description' => $description,
                'year' => $year,
                'amount_claimed' => $claimed,
                'amount_approved' => $claimed * $approved,
                'disallowance' => $claimed - $claimed * $approved,
                'remark' => $approved < 1 ? 'Part of the cost has no receipt' : null,
                'sort_order' => $order,
            ]);
        }

        return $schedule->load('items');
    }

    private function evaluation(Company $company, AssetSchedule $schedule): Evaluation
    {
        $evaluation = $company->evaluations()->create([
            'reference_note' => "Sample evaluation for {$schedule->year_of_claim}",
            'evaluation_date' => "{$schedule->year_of_claim}-10-20",
            'prepared_by' => 'Sample Evaluator',
        ]);

        $year = $evaluation->years()->create([
            'year' => $schedule->year_of_claim,
            'disallowance_amount' => $schedule->total_disallowance,
            'disallowance_comment' => 'Costs without receipts',
            'sort_order' => 0,
        ]);

        foreach (AssetScheduleItem::CATEGORIES as $order => $category) {
            $items = $schedule->items->where('category', $category);

            $year->costCentres()->create([
                'cost_centre_name' => $category,
                'local_content_value' => $items->where('location', 'Local')->sum('amount_approved'),
                'foreign_content_value' => $items->where('location', 'Foreign')->sum('amount_approved'),
                'sort_order' => $order,
            ]);
        }

        return $evaluation;
    }

    private function finalBrief(Company $company, AssetSchedule $schedule, Evaluation $evaluation, bool $certified): void
    {
        // The same step as "Push to final briefs" in the app
        app(EvaluationController::class)->pushToFinalBriefs($evaluation);

        $year = $schedule->year_of_claim;
        $brief = FinalBrief::where('company_id', $company->companyId)->where('year_of_claim', $year)->firstOrFail();

        $brief->update([
            'location_of_assets' => "{$company->companyCity}, {$company->state}",
            'nice_ref_no' => $schedule->nice_no,
            'date_of_inspection' => $schedule->date_of_inspection,
            'officer_name' => 'Sample Evaluator',
            'officer_designation' => 'Evaluation officer',
            'officer_signature_date' => "{$year}-11-05",
            'status' => $certified ? 'finalized' : 'draft',
        ]);

        if (! $certified) {
            return;
        }

        $foreign = (float) $company->financialDetails()->value('foreignEquity');

        Certificate::create([
            'final_brief_id' => $brief->id,
            'iid_no' => app(AcceptanceReferenceGenerator::class)->generate($company),
            'date_of_issue' => "{$year}-12-01",
            'address_and_location' => "{$company->companyAddress}, {$company->companyCity}",
            'nigerian_equity_percent' => 100 - $foreign,
            'foreign_equity_percent' => $foreign,
            'local_loans_percent' => 0,
            'foreign_loans_percent' => 0,
        ]);
    }

    /** Follows on from the highest number in use, as the app does. */
    private function nextFileNumber(): string
    {
        $highest = Company::whereNotNull('file_number')->pluck('file_number')
            ->map(fn ($n) => (int) preg_replace('/\D/', '', $n))
            ->max();

        return (string) (($highest ?: 10000) + 1);
    }
}
