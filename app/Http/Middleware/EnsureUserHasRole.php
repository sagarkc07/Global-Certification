<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:customer') or ->middleware('role:admin,customer')
 */
class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(UserRole::from(...), $roles);

        abort_unless($user instanceof User && $user->hasRole(...$allowed), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
