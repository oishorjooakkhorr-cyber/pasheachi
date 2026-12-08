<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Http\Requests\AssignRunnerRequest;
use App\Models\Errand;
use App\Models\User;
use App\Services\RunnerMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F4: a client picks a runner for a posted errand, or lets the system assign the best one.
 */
class RunnerAssignmentController extends Controller
{
    public function __construct(private RunnerMatcher $matcher) {}

    /**
     * List the client's errands that are still waiting for a runner.
     */
    public function index(Request $request): View
    {
        $errands = Errand::query()
            ->with(['familyMember', 'category'])
            ->where('client_id', $request->user()->id)
            ->where('status', ErrandStatus::Posted)
            ->whereNull('runner_id')
            ->orderBy('scheduled_at')
            ->get();

        return view('errands.awaiting-runner', ['errands' => $errands]);
    }

    /**
     * Show the runners in the family member's district for one errand.
     */
    public function show(Request $request, Errand $errand): View|RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        if ($this->isTaken($errand)) {
            return $this->alreadyAssigned();
        }

        return view('errands.choose-runner', [
            'errand' => $errand->load(['familyMember', 'category']),
            'runners' => $this->matcher->candidates($errand),
            'matcher' => $this->matcher,
        ]);
    }

    /**
     * Assign the runner the client picked.
     */
    public function store(AssignRunnerRequest $request, Errand $errand): RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        if ($this->isTaken($errand)) {
            return $this->alreadyAssigned();
        }

        $runner = User::runners()->findOrFail($request->validated('runner_id'));

        if (! $this->matcher->assign($errand, $runner)) {
            return redirect()->route('errands.choose-runner', $errand)
                ->with('error', 'That runner is not available for this errand. Please pick another.');
        }

        return redirect()->route('client.errands.index')->with('status', "{$runner->name} will do your errand.");
    }

    /**
     * Let the system assign the best available runner.
     */
    public function auto(Request $request, Errand $errand): RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        if ($this->isTaken($errand)) {
            return $this->alreadyAssigned();
        }

        $runner = $this->matcher->best($errand);

        if (! $runner || ! $this->matcher->assign($errand, $runner)) {
            return redirect()->route('errands.choose-runner', $errand)
                ->with('error', 'No runner is available in this district right now. Please try again later.');
        }

        return redirect()->route('client.errands.index')->with('status', "{$runner->name} was assigned to your errand.");
    }

    private function authorizeOwner(Request $request, Errand $errand): void
    {
        abort_unless($errand->client_id === $request->user()->id, 403);
    }

    private function isTaken(Errand $errand): bool
    {
        return $errand->status !== ErrandStatus::Posted || $errand->runner_id !== null;
    }

    private function alreadyAssigned(): RedirectResponse
    {
        return redirect()->route('client.errands.index')->with('status', 'This errand already has a runner.');
    }
}
