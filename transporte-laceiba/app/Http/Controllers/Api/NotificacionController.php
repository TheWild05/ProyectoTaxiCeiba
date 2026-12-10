<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificacionController extends Controller
{
    // CONSULTAR NOTIFICACIONES
    public function index(Request $request)
    {
        abort_unless(
            Schema::hasTable('notifications'),
            503,
            'Notificaciones temporalmente no disponibles'
        );

        $usuario = Usuario::findOrFail(
            $request->user()->id
        );

        $notificaciones = $usuario->notifications()
            ->latest()
            ->paginate(20);

        return response()->json([
            'notificaciones' => $notificaciones,
            'sin_leer' => $usuario->unreadNotifications()->count(),
        ], 200);
    }

    // MARCAR UNA NOTIFICACION COMO LEIDA
    public function marcarLeida(Request $request, $id)
    {
        abort_unless(
            Schema::hasTable('notifications'),
            503,
            'Notificaciones temporalmente no disponibles'
        );

        $usuario = Usuario::findOrFail(
            $request->user()->id
        );

        $notificacion = $usuario->notifications()
            ->findOrFail($id);

        $notificacion->markAsRead();

        return response()->json([
            'message' => 'Notificación marcada como leída',
        ], 200);
    }

    // MARCAR TODAS COMO LEIDAS
    public function marcarTodasLeidas(Request $request)
    {
        abort_unless(
            Schema::hasTable('notifications'),
            503,
            'Notificaciones temporalmente no disponibles'
        );

        $usuario = Usuario::findOrFail(
            $request->user()->id
        );

        $usuario->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return response()->json([
            'message' => 'Todas las notificaciones marcadas como leídas',
        ], 200);
    }
}