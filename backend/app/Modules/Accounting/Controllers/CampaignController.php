<?php

namespace App\Modules\Accounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Campaign;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    /** GET /accounting/campaigns */
    public function index(Request $request)
    {
        $query = Campaign::with(['product', 'store', 'creator'])->latest();

        if ($request->product_id) $query->where('product_id', $request->product_id);
        if ($request->store_id)   $query->where('store_id', $request->store_id);
        if ($request->platform)   $query->where('platform', $request->platform);
        if ($request->date_from)  $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to)    $query->whereDate('created_at', '<=', $request->date_to);

        $perPage = min(100, max(1, (int) $request->get('per_page', 20)));

        return response()->json($query->paginate($perPage));
    }

    /**
     * POST /accounting/campaigns
     * PRD §17.3 — تسجيل الحملة الإعلانية مع ربطها بمنتج ومتجر
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'store_id'   => 'nullable|exists:stores,id',
            'platform'   => 'required|in:facebook,instagram,google,tiktok,other',
            'budget'     => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'notes'      => 'nullable|string',
        ]);

        // PRD §17.3 — احتساب عدد الأيام تلقائياً
        $startDate = \Carbon\Carbon::parse($validated['start_date']);
        $endDate   = \Carbon\Carbon::parse($validated['end_date']);
        $durationDays = $startDate->diffInDays($endDate) + 1;

        $campaign = Campaign::create(array_merge($validated, [
            'duration_days' => $durationDays,
            'created_by'    => auth()->id(),
        ]));

        // PRD §17.3 — تحميل تكلفة الحملة فوراً كمصروف
        \App\Modules\Accounting\Models\Expense::create([
            'category'       => 'marketing',
            'sub_category'   => "campaign_{$campaign->id}",
            'amount'         => $validated['budget'],
            'description'    => "حملة إعلانية: {$validated['name']}",
            'store_id'       => $validated['store_id'] ?? null,
            'reference_type' => 'campaign',
            'reference_id'   => $campaign->id,
            'expense_scope'  => 'business',
            'expense_date'   => $validated['start_date'],
            'created_by'     => auth()->id(),
        ]);

        return response()->json([
            'message'  => 'Campaign created and expense auto-registered',
            'campaign' => $campaign->load('product', 'store'),
        ], 201);
    }

    /** GET /accounting/campaigns/{campaign} */
    public function show(Campaign $campaign)
    {
        return response()->json($campaign->load('product', 'store', 'creator'));
    }

    /** PUT /accounting/campaigns/{campaign} */
    public function update(Request $request, Campaign $campaign)
    {
        $validated = $request->validate([
            'name'       => 'sometimes|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'store_id'   => 'nullable|exists:stores,id',
            'platform'   => 'sometimes|in:facebook,instagram,google,tiktok,other',
            'budget'     => 'sometimes|numeric|min:0',
            'start_date' => 'sometimes|date',
            'end_date'   => 'sometimes|date',
            'notes'      => 'nullable|string',
        ]);

        // PRD §18.2 — إعادة حساب duration_days عند تعديل التواريخ
        $startDate = isset($validated['start_date'])
            ? \Carbon\Carbon::parse($validated['start_date'])
            : $campaign->start_date;
        $endDate = isset($validated['end_date'])
            ? \Carbon\Carbon::parse($validated['end_date'])
            : $campaign->end_date;

        if ($startDate && $endDate) {
            $validated['duration_days'] = $startDate->diffInDays($endDate) + 1;
        }

        $campaign->update(array_merge($validated, ['updated_by' => auth()->id()]));

        // PRD §18.2 — sync the linked expense when budget/store/date changes
        if (isset($validated['budget']) || isset($validated['store_id']) || isset($validated['start_date'])) {
            $expense = \App\Modules\Accounting\Models\Expense::where('reference_type', 'campaign')
                ->where('reference_id', $campaign->id)
                ->first();

            if ($expense) {
                $expenseUpdate = [];
                if (isset($validated['budget'])) {
                    $expenseUpdate['amount'] = $validated['budget'];
                }
                if (isset($validated['store_id'])) {
                    $expenseUpdate['store_id'] = $validated['store_id'];
                }
                if (isset($validated['start_date'])) {
                    $expenseUpdate['expense_date'] = $validated['start_date'];
                }
                if (!empty($expenseUpdate)) {
                    $expenseUpdate['description'] = "حملة إعلانية: {$campaign->name}";
                    $expense->update($expenseUpdate);
                }
            }
        }

        return response()->json([
            'message'  => 'Campaign updated',
            'campaign' => $campaign->fresh()->load('product', 'store'),
        ]);
    }

    /** DELETE /accounting/campaigns/{campaign} */
    public function destroy(Campaign $campaign)
    {
        // Delete the auto-registered expense when campaign is deleted
        \App\Modules\Accounting\Models\Expense::where('reference_type', 'campaign')
            ->where('reference_id', $campaign->id)
            ->delete();

        $campaign->delete();
        return response()->json(['message' => 'Campaign deleted']);
    }
}
