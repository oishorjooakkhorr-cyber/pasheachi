<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F6: a client sees the care history (every errand) of one family member.
 */
class CareHistoryController extends Controller
{
    /**
     * Show one family member's errands, newest first, 15 per page, each with
     * its category, runner and proofs.
     */
    public function show(FamilyMember $familyMember): View
    {
        Gate::authorize('view', $familyMember);

        $errands = $familyMember->errands()
            ->with(['category', 'runner', 'proofs'])
            ->latest('scheduled_at')
            ->paginate(15);

        return view('family.history', [
            'familyMember' => $familyMember,
            'errands' => $errands,
        ]);
    }
}
