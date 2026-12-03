<?php

namespace App\Http\Controllers;

use App\Enums\TrustLevel;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Requests\RegisterRunnerRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * F11: runner sign-up with document upload.
 * The account stays PENDING until an admin approves it (F19).
 */
class RunnerRegistrationController extends Controller
{
    /**
     * Show the runner sign-up form.
     */
    public function create(): View
    {
        return view('runner.register', ['districts' => config('districts')]);
    }

    /**
     * Save the new runner and their documents.
     */
    public function store(RegisterRunnerRequest $request): RedirectResponse
    {
        // NID and police clearance go to the private disk (only admins may
        // see them). The profile photo goes to the public disk.
        $nid = $request->file('nid_document')->store('runner-documents', 'local');
        $police = $request->file('police_clearance')->store('runner-documents', 'local');
        $photo = $request->file('profile_photo')->store('runner-documents', 'public');

        // The password is hashed automatically by the 'hashed' cast in User.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => UserRole::Runner,
            'district' => $request->district,
            'nid_document' => $nid,
            'police_clearance' => $police,
            'profile_photo' => $photo,
            'verification_status' => VerificationStatus::Pending,
            'trust_level' => TrustLevel::Bronze,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('runner.pending');
    }

    /**
     * "Waiting for approval" page.
     */
    public function pending(): View
    {
        return view('runner.pending', ['runner' => auth()->user()]);
    }
}