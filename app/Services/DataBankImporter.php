<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Items;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DataBankImporter
{
    // The workbook's lookup screen repeats rows from the data sheet, so it is never imported
    private const IGNORED_SHEETS = ['search'];

    // Item field => accepted column headings (lower case, spaces collapsed)
    private const HEADINGS = [
        'description' => ['description'],
        'year' => ['year'],
        'value' => ['value', 'value (₦)', 'unit rate', 'unit rate ₦/m2'],
        'itemCode' => ['code', 'stc code', 'item code'],
        'brand' => ['brand'],
        'type' => ['type'],
        'model' => ['model'],
        'source' => ['source', 'reference'],
        'category' => ['category', 'group'],
        'comment' => ['comment'],
        'unit' => ['unit'],
    ];

    public function import(string $path, bool $dryRun = false): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $names = method_exists($reader, 'listWorksheetNames') ? $reader->listWorksheetNames($path) : [];
        $wanted = array_values(array_filter(
            $names,
            fn ($name) => ! in_array(mb_strtolower(trim($name)), self::IGNORED_SHEETS, true)
        ));
        if ($wanted) {
            $reader->setLoadSheetsOnly($wanted);
        }

        $spreadsheet = $reader->load($path);
        $categories = $this->categoryMap();
        $seen = $this->existingKeys();

        $rows = [];
        $skipped = [];
        $duplicates = 0;
        $sheets = [];
        $now = now();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            // Read only as far as the last filled cell: the data sheet reports 16,384 columns,
            // and toArray() would build every one of them
            $data = $sheet->rangeToArray(
                'A1:' . $sheet->getHighestDataColumn() . $sheet->getHighestDataRow(),
                null,
                false,
                false,
                false
            );
            [$headerIndex, $columns] = $this->findHeader($data);

            if ($headerIndex === null) {
                continue;
            }

            $sheets[] = $sheet->getTitle();

            for ($i = $headerIndex + 1; $i < count($data); $i++) {
                $cell = fn (string $field) => isset($columns[$field])
                    ? $this->clean($data[$i][$columns[$field]] ?? null)
                    : null;

                $description = $cell('description');
                $rawValue = $cell('value');

                // Blank and spacer rows
                if ($description === null && $rawValue === null) {
                    continue;
                }

                $value = $this->parseValue($rawValue);
                $year = $this->parseYear($cell('year'));

                $reasons = [];
                if ($description === null) {
                    $reasons[] = 'No description';
                }
                if ($value === null) {
                    $reasons[] = $rawValue === null ? 'No value' : 'Value is not a single amount';
                }
                if ($year === null) {
                    $reasons[] = 'Missing or invalid year';
                }

                if ($reasons) {
                    $skipped[] = [
                        'sheet' => $sheet->getTitle(),
                        'row' => $i + 1,
                        'description' => $description ?? '',
                        'year' => $cell('year') ?? '',
                        'value' => $rawValue ?? '',
                        'reason' => implode('; ', $reasons),
                    ];
                    continue;
                }

                $item = [
                    'description' => $description,
                    'year' => $year,
                    'value' => $value,
                    'itemCode' => $cell('itemCode'),
                    'brand' => $cell('brand'),
                    'type' => $cell('type'),
                    'model' => $cell('model'),
                    'source' => $cell('source'),
                    'comment' => $cell('comment') ?? ($cell('unit') ? 'Unit: ' . $cell('unit') : null),
                    'categoryId' => $categories[mb_strtolower($cell('category') ?? '')] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $key = $this->key($item);
                if (isset($seen[$key])) {
                    $duplicates++;
                    continue;
                }
                $seen[$key] = true;
                $rows[] = $item;
            }
        }

        if (! $sheets) {
            throw new \InvalidArgumentException('No sheet has Description, Year and Value columns.');
        }

        if (! $dryRun) {
            // All or nothing: a failure part-way leaves the data bank untouched
            DB::transaction(function () use ($rows) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    Items::insert($chunk);
                }
            });
        }

        return [
            'sheets' => $sheets,
            'imported' => count($rows),
            'duplicates' => $duplicates,
            'skipped' => $skipped,
        ];
    }

    private function findHeader(array $data): array
    {
        foreach (array_slice($data, 0, 15) as $index => $row) {
            $columns = [];

            foreach ($row as $column => $heading) {
                $heading = mb_strtolower($this->clean($heading) ?? '');

                foreach (self::HEADINGS as $field => $accepted) {
                    if (! isset($columns[$field]) && in_array($heading, $accepted, true)) {
                        $columns[$field] = $column;
                    }
                }
            }

            if (isset($columns['description'], $columns['year'], $columns['value'])) {
                // In the data sheet the category sits, unheaded, just left of Description
                $left = $columns['description'] - 1;
                if (! isset($columns['category']) && $left >= 0 && $this->clean($row[$left]) === null) {
                    $columns['category'] = $left;
                }

                // The civil sheet keeps its unit of measure under "Column2"
                foreach ($row as $column => $heading) {
                    if (mb_strtolower($this->clean($heading) ?? '') === 'column2') {
                        $columns['unit'] = $column;
                    }
                }

                return [$index, $columns];
            }
        }

        return [null, []];
    }

    private function clean($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? (string) $value);

        return $value === '' ? null : $value;
    }

    /** Ranges, percentages, foreign currency and badly typed figures return null rather than a guess. */
    private function parseValue(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $value = str_replace(['₦', ' '], '', $value);

        if (is_numeric($value)) {
            return round((float) $value, 2);
        }

        return preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $value)
            ? round((float) str_replace(',', '', $value), 2)
            : null;
    }

    private function parseYear(?string $year): ?int
    {
        if ($year === null || ! ctype_digit($year)) {
            return null;
        }

        $year = (int) $year;

        return $year >= 1900 && $year <= (int) date('Y') ? $year : null;
    }

    /** Items with the same description, year, value, code and source are the same record. */
    private function key(array $item): string
    {
        return md5(mb_strtolower(implode('|', [
            $this->clean($item['description'] ?? null),
            (int) ($item['year'] ?? 0),
            number_format((float) ($item['value'] ?? 0), 2, '.', ''),
            $this->clean($item['itemCode'] ?? null),
            $this->clean($item['source'] ?? null),
        ])));
    }

    private function existingKeys(): array
    {
        $keys = [];

        $query = Items::query()->select('itemId', 'description', 'year', 'value', 'itemCode', 'source');
        foreach ($query->lazyById(1000, 'itemId') as $item) {
            $keys[$this->key($item->getAttributes())] = true;
        }

        return $keys;
    }

    /** Category name (lower case) => categoryId. Only existing categories are matched. */
    private function categoryMap(): array
    {
        $table = (new Category())->getTable();
        $column = collect(['categoryName', 'category', 'name', 'title', 'description'])
            ->first(fn ($candidate) => Schema::hasColumn($table, $candidate));

        if (! $column) {
            return [];
        }

        return Category::all()
            ->mapWithKeys(fn ($c) => [mb_strtolower(trim((string) $c->{$column})) => $c->categoryId])
            ->all();
    }
}