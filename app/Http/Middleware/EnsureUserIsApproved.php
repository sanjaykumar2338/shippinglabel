<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role !== 'admin' && ! $user->is_approved) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account is pending administrator approval.',
                ], Response::HTTP_FORBIDDEN);
            }

            return redirect()->route('approval.pending');
        }

        return $next($request);
    }
}
