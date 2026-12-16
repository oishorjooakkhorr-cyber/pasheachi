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
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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
        // Keep identity documents private; only the profile photo is public.
        $disks = [
            'nid_document' => 'local',
            'police_clearance' => 'local',
            'profile_photo' => 'public',
        ];
        $paths = [];

        try {
            foreach ($disks as $field => $disk) {
                $path = $request->file($field)->store('runner-documents', $disk);

                if (! $path) {
                    throw ValidationException::withMessages([$field => 'File could not be uploaded. Please try again.']);
                }

                $paths[$field] = $path;
            }

            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone' => $request->validated('phone'),
                'password' => $request->validated('password'),
                'role' => UserRole::Runner,
                'district' => $request->validated('district'),
                ...$paths,
                'verification_status' => VerificationStatus::Pending,
                'trust_level' => TrustLevel::Bronze,
            ]);
        } catch (Throwable $exception) {
            // A failed registration must not leave personal documents behind.
            foreach ($paths as $field => $path) {
                Storage::disk($disks[$field])->delete($path);
            }

            throw $exception;
        }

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
