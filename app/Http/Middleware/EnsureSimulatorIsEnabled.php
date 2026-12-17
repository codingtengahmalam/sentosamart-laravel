<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The simulated Store System's routes exist only while `monitoring.simulator.enabled` is on;
 * otherwise they answer 404 as if they weren't there.
 */
class EnsureSimulatorIsEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('monitoring.simulator.enabled')) {
            return response()->json(['error' => 'Not found'], Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
