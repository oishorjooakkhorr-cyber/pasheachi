<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F5: the client follows an errand step by step.
 */
class ErrandStatusController extends Controller
{
    public function show(Request $request, Errand $errand): View
    {
        $this->ensureOwner($request, $errand);

        $errand->load(['familyMember', 'category', 'runner']);

        return view('errands.track', [
            'errand' => $errand,
            'steps' => $this->steps($errand),
        ]);
    }

    // The tracking page asks this every few seconds and reloads itself
    // when the status has changed.
    public function status(Request $request, Errand $errand): JsonResponse
    {
        $this->ensureOwner($request, $errand);

        return response()->json(['status' => $errand->status->value]);
    }

    private function ensureOwner(Request $request, Errand $errand): void
    {
        abort_unless((int) $errand->client_id === (int) $request->user()->id, 403);
    }

    /**
     * The five steps with a time and a state (done, current or upcoming).
     */
    private function steps(Errand $errand): array
    {
        $flow = [
            [ErrandStatus::Posted, 'Posted', $errand->created_at],
            [ErrandStatus::Accepted, 'Accepted', $errand->accepted_at],
            [ErrandStatus::OnTheWay, 'On the way', $errand->on_the_way_at],
            [ErrandStatus::InProgress, 'In progress', $errand->in_progress_at],
            [ErrandStatus::Completed, 'Completed', $errand->completed_at],
        ];

        $current = -1;
        foreach ($flow as $index => [$status]) {
            if ($errand->status === $status) {
                $current = $index;
            }
        }

        $steps = [];
        foreach ($flow as $index => [$status, $label, $time]) {
            $steps[] = [
                'label' => $label,
                'time' => $time,
                'state' => match (true) {
                    $index === $current && $status !== ErrandStatus::Completed => 'current',
                    $index <= $current => 'done',
                    default => 'upcoming',
                },
            ];
        }

        return $steps;
    }
}
