<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyMemberRequest;
use App\Models\FamilyMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F1: a client adds, views, edits and removes their family members.
 */
class FamilyMemberController extends Controller
{
    /**
     * Show the logged-in client's family members.
     */
    public function index(Request $request): View
    {
        $familyMembers = $request->user()->familyMembers()->orderBy('name')->get();

        return view('family.index', ['familyMembers' => $familyMembers]);
    }

    /**
     * Show the empty form for adding a family member.
     */
    public function create(): View
    {
        return view('family.form', [
            'familyMember' => new FamilyMember,
            'districts' => config('districts'),
        ]);
    }

    /**
     * Save a new family member for the logged-in client.
     */
    public function store(FamilyMemberRequest $request): RedirectResponse
    {
        $request->user()->familyMembers()->create($request->validated());

        return redirect()->route('family.index')->with('status', 'Family member added.');
    }

    /**
     * Show the form filled in with one family member's details.
     */
    public function edit(FamilyMember $familyMember): View
    {
        return view('family.form', [
            'familyMember' => $familyMember,
            'districts' => config('districts'),
        ]);
    }

    /**
     * Save the changes to a family member.
     */
    public function update(FamilyMemberRequest $request, FamilyMember $familyMember): RedirectResponse
    {
        $familyMember->update($request->validated());

        return redirect()->route('family.index')->with('status', 'Family member updated.');
    }

    /**
     * Remove a family member.
     */
    public function destroy(FamilyMember $familyMember): RedirectResponse
    {
        $familyMember->delete();

        return redirect()->route('family.index')->with('status', 'Family member removed.');
    }
}
