<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $validRoles = array_values(array_filter(
            $roles,
            static fn (string $role): bool => UserRole::tryFrom($role) !== null,
        ));

        abort_unless($request->user()?->hasAnyRole(...$validRoles), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
