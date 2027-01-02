<?php

namespace App\Http\Controllers;

use App\Models\DataBankRequest;
use App\Models\InspectionExtractItems;
use App\Models\Items;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataBankRequestController extends Controller
{
    /** Extract items with the state of their latest conversion request */
    public function extractItems(Request $request)
    {
        $search = $request->query('search');

        $page = InspectionExtractItems::with('extract')
            ->when($search, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhereHas('extract', fn ($e) => $e->where('companyName', 'like', "%{$search}%"));
            }))
            ->orderByDesc('extractItemId')
            ->paginate(10);

        $latest = DataBankRequest::whereIn('extract_item_id', collect($page->items())->pluck('extractItemId'))
            ->orderBy('id')
            ->get()
            ->keyBy('extract_item_id'); // later requests replace earlier ones

        return response()->json([
            'data' => collect($page->items())->map(fn ($item) => array_merge($item->attributesToArray(), [
                'companyName' => $item->extract?->companyName,
                'status' => $latest->get($item->extractItemId)?->status,
                'reviewNote' => $latest->get($item->extractItemId)?->review_note,
            ])),
            'last_page' => $page->lastPage(),
        ]);
    }

    public function index()
    {
        $requests = DataBankRequest::where('status', 'pending')->orderBy('id')->get();
        $users = User::find($requests->pluck('requested_by')->unique()->all());

        return response()->json([
            'data' => $requests->map(function ($r) use ($users) {
                $user = $users->find($r->requested_by);

                return [
                    'id' => $r->id,
                    'payload' => $r->payload,
                    'requestedBy' => $user?->name ?? $user?->email ?? "User {$r->requested_by}",
                    'requestedAt' => $r->created_at->format('j M Y'),
                    'own' => $r->requested_by === auth()->id(),
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'extract_item_id' => 'required|integer|exists:inspection_extract_items,extractItemId',
            'description' => 'required|string',
            'year' => 'required|integer|min:1900|max:' . date('Y'),
            'value' => 'required|numeric|min:0',
            'assetCategory' => 'required|string|max:255',
            'itemCode' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:255',
            'comment' => 'nullable|string|max:255',
        ]);

        $open = DataBankRequest::where('extract_item_id', $data['extract_item_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($open) {
            return response()->json(['message' => 'This item is already awaiting approval or in the data bank.'], 422);
        }

        $record = DataBankRequest::create([
            'extract_item_id' => $data['extract_item_id'],
            'payload' => collect($data)->except('extract_item_id')->all(),
            'requested_by' => auth()->id(),
        ]);

        return response()->json(['data' => $record], 201);
    }

    public function approve(DataBankRequest $dataBankRequest)
    {
        return $this->review($dataBankRequest->id, 'approved');
    }

    public function reject(Request $request, DataBankRequest $dataBankRequest)
    {
        $data = $request->validate(['note' => 'required|string|max:255']);

        return $this->review($dataBankRequest->id, 'rejected', $data['note']);
    }

    private function review(int $id, string $status, ?string $note = null)
    {
        return DB::transaction(function () use ($id, $status, $note) {
            // Locked so that two approvers cannot create the record twice
            $record = DataBankRequest::lockForUpdate()->findOrFail($id);

            if ($record->status !== 'pending') {
                return response()->json(['message' => 'This request has already been reviewed.'], 422);
            }

            if ($record->requested_by === auth()->id()) {
                return response()->json(['message' => 'Someone else has to review your request.'], 403);
            }

            $item = $status === 'approved' ? Items::create($record->payload) : null;

            $record->update([
                'status' => $status,
                'review_note' => $note,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'item_id' => $item?->itemId,
            ]);

            return response()->json(['data' => $record]);
        });
    }
}