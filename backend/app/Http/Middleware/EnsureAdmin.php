<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            if (! $request->is('api/*')) {
                return redirect()->guest(route('login'))->withErrors(['email' => 'Esta cuenta no tiene permiso de administracion.']);
            }

            return response()->json(['message' => 'No tienes autorización para administrar el catálogo.'], 403);
        }

        return $next($request);
    }
}
