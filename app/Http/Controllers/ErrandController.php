<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Http\Requests\StoreErrandRequest;
use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\ErrandCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F2: a client posts an errand for one of their family members.
 */
class ErrandController extends Controller
{
    /**
     * Show the empty form for posting an errand.
     */
    public function create(Request $request): View
    {
        return view('errands.create', [
            'categories' => ErrandCategory::where('is_active', true)->orderBy('name')->get(),
            'familyMembers' => $request->user()->familyMembers()->orderBy('name')->get(),
            'rate' => CurrencyRate::forUser($request->user()),
        ]);
    }

    /**
     * Save a new errand for the logged-in client with the status POSTED.
     *
     * The category's current fee is copied into the errand, so a later fee
     * change by the admin does not change errands already posted.
     */
    public function store(StoreErrandRequest $request): RedirectResponse
    {
        $category = ErrandCategory::findOrFail($request->validated('errand_category_id'));

        // F17: an emergency errand gets the fixed priority fee on top.
        $urgent = $request->boolean('is_urgent');

        $request->user()->postedErrands()->create([
            ...$request->validated(),
            'service_fee' => $category->base_service_fee,
            'item_cost' => $request->validated('item_cost') ?? 0,
            'is_urgent' => $urgent,
            'priority_fee' => $urgent ? Errand::PRIORITY_FEE : 0,
            'status' => ErrandStatus::Posted,
        ]);

        return redirect()->route('client.errands.index')->with('status', $urgent
            ? 'Emergency errand posted. It will be shown first to runners.'
            : 'Errand posted.');
    }
}
