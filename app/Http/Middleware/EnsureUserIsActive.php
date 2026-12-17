<?php

namespace App\Http\Middleware;

use App\Monitoring\Actions\RecordUserVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs a disabled user out on their next request, and records every other user's last visit
 * (at most once per 5 minutes).
 */
class EnsureUserIsActive
{
    public function __construct(private RecordUserVisit $recordUserVisit) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->isDisabled()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun ini sudah dinonaktifkan. Hubungi Admin.',
            ]);
        }

        $this->recordUserVisit->handle($user, now());

        return $next($request);
    }
}
