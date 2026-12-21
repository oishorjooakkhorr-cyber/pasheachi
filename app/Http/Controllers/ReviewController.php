<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Errand;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F9: after an errand is completed, the client rates the runner from 1 to 5
 * and can leave a comment, once per errand.
 */
class ReviewController extends Controller
{
    /**
     * Show the rating form for one errand.
     */
    public function create(Errand $errand): View
    {
        Gate::authorize('create', [Review::class, $errand]);

        $errand->load(['category', 'familyMember', 'runner']);

        return view('reviews.create', ['errand' => $errand]);
    }

    /**
     * Save the client's rating and comment for the errand.
     */
    public function store(StoreReviewRequest $request, Errand $errand): RedirectResponse
    {
        Gate::authorize('create', [Review::class, $errand]);

        $errand->review()->create($request->validated());

        return redirect()->route('client.errands.index')
            ->with('status', 'Thank you! Your rating was saved.');
    }
}
