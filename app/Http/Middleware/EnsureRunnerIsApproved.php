<?php

namespace App\Http\Middleware;

use App\Enums\VerificationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F11: a runner who is still pending (or was rejected) is sent to the
 * "Your runner account" page instead of seeing an error page.
 *
 * Used in routes as 'runner.approved', after 'auth' and 'role:runner'.
 * The pending page itself is let through, so it can always be shown.
 */
class EnsureRunnerIsApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $approved = $request->user()?->verification_status === VerificationStatus::Approved;

        if (! $approved && ! $request->routeIs('runner.pending')) {
            return redirect()->route('runner.pending');
        }

        return $next($request);
    }
}
