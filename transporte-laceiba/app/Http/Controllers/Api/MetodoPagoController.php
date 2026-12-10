<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PasarelaSimulada;
use Illuminate\Http\Request;

class MetodoPagoController extends Controller
{
    public function __construct(private PasarelaSimulada $pasarela)
    {
    }

    public function index(Request $request)
    {
        $tarjetas = $request->user()
            ->metodosPago()
            ->orderByDesc('predeterminada')
            ->get();

        return response()->json($tarjetas);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'numero' => 'required|string|min:13|max:23',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|between:2000,2100',
            'cvv' => 'required|digits:3',
            'predeterminada' => 'boolean',
        ]);

        $resultado = $this->pasarela->guardarTarjeta(
            $datos['numero'], $datos['mes'], $datos['anio'], $datos['cvv']
        );

        if (!$resultado['ok']) {
            return response()->json(['message' => $resultado['mensaje']], 422);
        }

        $usuario = $request->user();

        // La primera tarjeta siempre queda como predeterminada
        $predeterminada = !$usuario->metodosPago()->exists() || ($datos['predeterminada'] ?? false);

        if ($predeterminada) {
            $usuario->metodosPago()->update(['predeterminada' => false]);
        }

        $tarjeta = $usuario->metodosPago()->create([
            'marca' => $resultado['marca'],
            'ultimos_cuatro' => $resultado['ultimos_cuatro'],
            'token_simulado' => $resultado['token'],
            'predeterminada' => $predeterminada,
        ]);

        return response()->json([
            'message' => 'Tarjeta guardada correctamente',
            'tarjeta' => $tarjeta,
        ], 201);
    }

    public function predeterminada(Request $request, $id)
    {
        $usuario = $request->user();

        $tarjeta = $usuario->metodosPago()->findOrFail($id);

        $usuario->metodosPago()->update(['predeterminada' => false]);
        $tarjeta->update(['predeterminada' => true]);

        return response()->json([
            'message' => 'Tarjeta predeterminada actualizada',
            'tarjeta' => $tarjeta,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $usuario = $request->user();

        $tarjeta = $usuario->metodosPago()->findOrFail($id);

        // Una tarjeta con pagos se conserva para no perder el historial
        if ($tarjeta->pagos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una tarjeta que ya tiene pagos',
            ], 409);
        }

        $tarjeta->delete();

        // Si era la predeterminada, otra toma su lugar
        if ($tarjeta->predeterminada) {
            $usuario->metodosPago()->first()?->update(['predeterminada' => true]);
        }

        return response()->json(['message' => 'Tarjeta eliminada correctamente']);
    }
}
