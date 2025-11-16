<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log user activity: user_id, endpoint, timestamp
        if ($request->user()) {
            Log::info('User Activity', [
                'user_id' => $request->user()->id,
                'endpoint' => $request->getPathInfo(),
                'method' => $request->getMethod(),
                'timestamp' => now()->toDateTimeString(),
                'ip_address' => $request->ip(),
            ]);
        }

        return $next($request);
    }
}
