<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstimateCostRequest;
use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\ErrandCategory;
use Illuminate\View\View;

/**
 * F3: a client sees the full cost of an errand in BDT and their own currency before paying.
 */
class ErrandCostController extends Controller
{
    /**
     * Show the cost estimate form, and the breakdown once a category is chosen.
     *
     * The total is service fee + item cost + priority fee (the Errand
     * model's total_cost) and the conversion uses the admin-set rate for
     * the client's preferred currency.
     */
    public function show(EstimateCostRequest $request): View
    {
        $categories = ErrandCategory::where('is_active', true)->orderBy('name')->get();
        $estimate = null;

        if ($request->filled('errand_category_id')) {
            $category = $categories->firstWhere('id', (int) $request->validated('errand_category_id'));

            $errand = new Errand([
                'service_fee' => $category->base_service_fee,
                'item_cost' => $request->validated('item_cost') ?? 0,
                'priority_fee' => $request->boolean('urgent') ? Errand::PRIORITY_FEE : 0,
            ]);

            $code = $request->user()->preferred_currency;
            $rate = $code ? CurrencyRate::find($code) : null;

            $estimate = [
                'category' => $category->name,
                'service_fee' => (float) $errand->service_fee,
                'item_cost' => (float) $errand->item_cost,
                'priority_fee' => (float) $errand->priority_fee,
                'total_bdt' => $errand->total_cost,
                'currency' => $code,
                'total_foreign' => $rate?->convertFromBdt($errand->total_cost),
            ];
        }

        return view('errands.cost', [
            'categories' => $categories,
            'estimate' => $estimate,
        ]);
    }
}
