<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowedRoles = [];
        foreach ($roles as $role) {
            array_push($allowedRoles, ...explode(',', $role));
        }

        abort_unless(
            $request->user() && in_array($request->user()->role, $allowedRoles, true),
            Response::HTTP_FORBIDDEN
        );

        return $next($request);
    }
}
