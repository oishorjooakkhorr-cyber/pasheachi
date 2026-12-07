<?php

namespace App\Http\Controllers;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RunnerTrustProfileController extends Controller
{
    public function show(Request $request): View
    {
        $runner = $request->user();

        $completedErrandsCount = $runner->assignedErrands()
            ->where('status', ErrandStatus::Completed->value)
            ->count();

        $averageRating = Review::query()
            ->whereHas('errand', function ($query) use ($runner) {
                $query->where('runner_id', $runner->id)
                    ->where('status', ErrandStatus::Completed->value);
            })
            ->avg('rating');

        $upheldDisputesCount = Dispute::query()
            ->where('status', DisputeStatus::Resolved->value)
            ->whereHas('errand', function ($query) use ($runner) {
                $query->where('runner_id', $runner->id);
            })
            ->count();

        return view('runner.profile', [
            'runner' => $runner,
            'trustLevel' => $runner->trust_level,
            'completedErrandsCount' => $completedErrandsCount,
            'averageRating' => $averageRating,
            'upheldDisputesCount' => $upheldDisputesCount,
        ]);
    }
}