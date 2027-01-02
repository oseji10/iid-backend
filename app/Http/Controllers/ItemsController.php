<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Items;
use App\Models\Category;
use App\Services\DataBankImporter;
use DB;
use Illuminate\Pagination\LengthAwarePaginator;


class ItemsController extends Controller
{
public function RetrieveAll(Request $request)
    {
        $limit = $request->input('limit', 10);
        $searchQuery = $request->input('query');
        
        $items = Items::with('category')
            ->when($searchQuery, function ($query, $searchQuery) {
                $query->where('description', 'like', "%{$searchQuery}%")
                    ->orWhere('itemCode', 'like', "%{$searchQuery}%");
                    
                    // ->orWhereRaw("CONCAT(firstName, ' ', lastName) LIKE ?", ["%{$searchQuery}%"])
                    // ->orWhereRaw("CONCAT(firstName, ' ', lastName, ' ', otherNames) LIKE ?", ["%{$searchQuery}%"]);
            })
            ->orderBy('itemId', 'asc')
            ->paginate($limit);
    
        return response()->json([
            'data' => $items->items(),
            'total' => $items->total(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }


    public function searchDataBank(Request $request)
    {
        $limit = $request->input('limit', 10);
        $searchQuery = $request->input('queryParameter');
        $rate = (float) $request->input('rate', 0) / 100;
        $yearUnderReview = (int) $request->input('yearUnderReview', date('Y')); // Ensure yearUnderReview is an integer
    
        $query = DB::table('items')
            ->select('itemId', 'year', 'value', 'description', 'itemCode', 'source', 'type', 'model', 'assetCategory')
            // Grouped, so the OR conditions cannot get round the filters below
            ->when($searchQuery, function ($query, $searchQuery) {
                $query->where(function ($q) use ($searchQuery) {
                    $q->where('year', 'like', "%{$searchQuery}%")
                        ->orWhere('value', 'like', "%{$searchQuery}%")
                        ->orWhere('description', 'like', "%{$searchQuery}%")
                        ->orWhere('brand', 'like', "%{$searchQuery}%")
                        ->orWhere('itemCode', 'like', "%{$searchQuery}%");
                });
            })
            ->when($request->input('source'), fn ($q, $v) => $q->where('source', 'like', "%{$v}%"))
            ->when($request->input('yearFrom'), fn ($q, $v) => $q->where('year', '>=', (int) $v))
            ->when($request->input('yearTo'), fn ($q, $v) => $q->where('year', '<=', (int) $v))
            ->when(is_numeric($request->input('minValue')), fn ($q) => $q->where('value', '>=', (float) $request->input('minValue')))
            ->when(is_numeric($request->input('maxValue')), fn ($q) => $q->where('value', '<=', (float) $request->input('maxValue')))
            ;

        // Categories present in these results, read before the category filter narrows them
        // select() replaces the row columns; otherwise distinct() compares whole rows
        $categories = (clone $query)
            ->select('assetCategory')
            ->whereNotNull('assetCategory')
            ->distinct()
            ->orderBy('assetCategory')
            ->pluck('assetCategory');

        $items = $query
            ->when($request->input('category'), fn ($q, $v) => $q->where('assetCategory', $v))
            ->get()
            ->map(function ($item) use ($rate, $yearUnderReview) {
                $item->value = (float) $item->value; // Ensure value is a float
                $item->year = (int) $item->year; // Ensure year is an integer
    
                // Perform calculation
                // $item->calculated_value = $item->value * pow(((1 + $rate)*100), ($item->year - $yearUnderReview));
                $item->calculated_value = $item->value * pow((1 + $rate), ($yearUnderReview - $item->year));

                return $item;
            });
    
        $paginatedItems = $this->paginate($items, $limit);
    
        return response()->json([
            'data' => $paginatedItems['data'],
            'total' => $paginatedItems['total'],
            'current_page' => $paginatedItems['current_page'],
            'last_page' => $paginatedItems['last_page'],
            'categories' => $categories,
        ]);
    }
    

    private function paginate($items, $perPage)
    {
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $total = $items->count();
        $itemsForPage = $items->slice(($currentPage - 1) * $perPage, $perPage)->values();
    
        return [
            'data' => $itemsForPage,
            'total' => $total,
            'current_page' => $currentPage,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    public function importDataBank(Request $request, DataBankImporter $importer)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
            'dryRun' => 'nullable|boolean',
        ]);

        // The full workbook has close to 10,000 rows
        set_time_limit(300);
        ini_set('memory_limit', '512M');

        try {
            $result = $importer->import(
                $request->file('file')->getRealPath(),
                $request->boolean('dryRun')
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The import failed and nothing was saved.'], 500);
        }

        return response()->json($result);
    }

    public function dataBankCategories()
    {
        return response()->json(['data' => $this->categoryList()]);
    }

    public function showDataBankItem($id)
    {
        return response()->json([
            'data' => Items::findOrFail($id),
            'categories' => $this->categoryList(),
        ]);
    }

    public function updateDataBankItem(Request $request, $id)
    {
        $item = Items::findOrFail($id);

        $data = $request->validate([
            'description' => 'required|string',
            'year' => 'required|integer|min:1900|max:' . date('Y'),
            'value' => 'required|numeric|min:0',
            'assetCategory' => 'nullable|string|max:255',
            'itemCode' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:255',
            'comment' => 'nullable|string|max:255',
        ]);

        $item->update($data);

        return response()->json(['data' => $item->fresh()]);
    }

    private function categoryList()
    {
        return Items::whereNotNull('assetCategory')->distinct()->orderBy('assetCategory')->pluck('assetCategory');
    }

    public function store(Request $request)
    {
        // Directly get the data from the request
        $data = $request->all();
    
        // Create a new user with the data (ensure that the fields are mass assignable in the model)
        $items = Items::create($data);
    
        // Return a response, typically JSON
        return response()->json([ $items,
        ], 201); // HTTP status code 201: Created
    }

    public function retrieveCategories(){
        $category = Category::all();
        return response()->json([
            $category
        ]);
    }
}