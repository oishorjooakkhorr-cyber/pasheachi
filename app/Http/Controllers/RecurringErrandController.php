<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringErrandRequest;
use App\Models\ErrandCategory;
use App\Models\RecurringErrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F7: a client sets up monthly errands that the system creates by itself,
 * and can pause or resume them.
 */
class RecurringErrandController extends Controller
{
    /**
     * Show the logged-in client's monthly rules.
     */
    public function index(Request $request): View
    {
        $recurringErrands = $request->user()->recurringErrands()
            ->with(['familyMember', 'category'])
            ->orderBy('day_of_month')
            ->get();

        return view('recurring.index', ['recurringErrands' => $recurringErrands]);
    }

    /**
     * Show the empty form for adding a monthly rule.
     */
    public function create(Request $request): View
    {
        return view('recurring.form', [
            'recurringErrand' => new RecurringErrand,
            ...$this->formOptions($request),
        ]);
    }

    /**
     * Save a new monthly rule for the logged-in client.
     */
    public function store(RecurringErrandRequest $request): RedirectResponse
    {
        $request->user()->recurringErrands()->create([
            ...$request->validated(),
            'next_run_date' => RecurringErrand::firstRunDate($request->validated('day_of_month')),
            'is_active' => true,
        ]);

        return redirect()->route('recurring.index')->with('status', 'Monthly errand added.');
    }

    /**
     * Show the form filled in with one rule's details.
     */
    public function edit(Request $request, RecurringErrand $recurringErrand): View
    {
        Gate::authorize('update', $recurringErrand);

        return view('recurring.form', [
            'recurringErrand' => $recurringErrand,
            ...$this->formOptions($request),
        ]);
    }

    /**
     * Save the changes to a rule. A new day of the month moves the next run date.
     */
    public function update(RecurringErrandRequest $request, RecurringErrand $recurringErrand): RedirectResponse
    {
        Gate::authorize('update', $recurringErrand);

        $recurringErrand->fill($request->validated());

        if ($recurringErrand->isDirty('day_of_month')) {
            $recurringErrand->next_run_date = RecurringErrand::firstRunDate($recurringErrand->day_of_month);
        }

        $recurringErrand->save();

        return redirect()->route('recurring.index')->with('status', 'Monthly errand updated.');
    }

    /**
     * Pause an active rule, or resume a paused one.
     *
     * On resume the next run date is worked out again from today, so months
     * missed while paused are not created all at once.
     */
    public function toggle(RecurringErrand $recurringErrand): RedirectResponse
    {
        Gate::authorize('update', $recurringErrand);

        $recurringErrand->is_active = ! $recurringErrand->is_active;

        if ($recurringErrand->is_active) {
            $recurringErrand->next_run_date = RecurringErrand::firstRunDate($recurringErrand->day_of_month);
        }

        $recurringErrand->save();

        return redirect()->route('recurring.index')->with(
            'status',
            $recurringErrand->is_active ? 'Monthly errand resumed.' : 'Monthly errand paused.'
        );
    }

    /**
     * The lists the form's drop-downs need: the client's family members and
     * the active categories.
     *
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        return [
            'familyMembers' => $request->user()->familyMembers()->orderBy('name')->get(),
            'categories' => ErrandCategory::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
