<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
$userRole = $request->user()?->role;
$allowed = $roles;
if (in_array('chef_departement', $roles)) {
    $allowed[] = 'admin';
}
if (! $request->user() || ! in_array($userRole, $allowed)) {            return response()->json([
                'message' => 'Accès refusé',
                'user' => $request->user(),
                'roles_attendus' => $roles,
            ], 403);
        }

        return $next($request);
    }
}
