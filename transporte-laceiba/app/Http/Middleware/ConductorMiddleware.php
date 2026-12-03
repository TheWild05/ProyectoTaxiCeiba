<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConductorMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response
    {
        $usuario = $request->user();

        if (!$usuario) {
            return response()->json([
                'message' => 'Usuario no autenticado'
            ], 401);
        }

        if ($usuario->estado !== 'activo') {
            return response()->json([
                'message' => 'La cuenta está bloqueada'
            ], 403);
        }

        if ($usuario->rol !== 'conductor') {
            return response()->json([
                'message' => 'Acceso exclusivo para conductores'
            ], 403);
        }

        return $next($request);
    }
}
