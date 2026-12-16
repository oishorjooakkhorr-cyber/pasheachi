<?php

namespace App\Http\Controllers;

use App\Services\RunnerTrustLevelService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RunnerTrustProfileController extends Controller
{
    public function show(Request $request, RunnerTrustLevelService $trustService): View
    {
        $runner = $request->user();

        return view('runner.profile', [
            'runner' => $runner,
            'trustLevel' => $trustService->recalculate($runner),
            'trustRules' => config('trust.levels', []),
            'highValueThreshold' => config('trust.high_value_threshold_bdt'),
            ...$trustService->statistics($runner),
        ]);
    }
}
