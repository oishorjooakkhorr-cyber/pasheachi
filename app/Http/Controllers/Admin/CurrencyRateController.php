<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CurrencyRateRequest;
use App\Models\CurrencyRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F3: the admin adds, updates and removes the exchange rates used to show errand costs in the client's currency.
 */
class CurrencyRateController extends Controller
{
    /**
     * Show every rate with the form for adding a new one.
     */
    public function index(): View
    {
        return view('admin.rates', [
            'rates' => CurrencyRate::orderBy('code')->get(),
        ]);
    }

    /**
     * Save a new currency rate.
     */
    public function store(CurrencyRateRequest $request): RedirectResponse
    {
        CurrencyRate::create($request->validated());

        return redirect()->route('admin.rates.index')->with('status', 'Rate added.');
    }

    /**
     * Change the rate of one currency.
     */
    public function update(CurrencyRateRequest $request, CurrencyRate $currencyRate): RedirectResponse
    {
        $currencyRate->update($request->validated());

        return redirect()->route('admin.rates.index')->with('status', "{$currencyRate->code} rate updated.");
    }

    /**
     * Remove a currency rate. Clients using it see BDT only until a new rate is added.
     */
    public function destroy(CurrencyRate $currencyRate): RedirectResponse
    {
        $currencyRate->delete();

        return redirect()->route('admin.rates.index')->with('status', "{$currencyRate->code} rate removed.");
    }
}
