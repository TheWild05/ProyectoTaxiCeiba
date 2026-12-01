<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Retiro;
use Illuminate\Http\Request;

class RetiroController extends Controller
{
    // Listar retiros
    public function index()
    {
        abort_unless(app()->environment('local'), 403);

        $retiros = Retiro::all();

        return response()->json($retiros);
    }

    // Buscar retiro por ID
    public function show($id)
    {
        abort_unless(app()->environment('local'), 403);

        $retiro = Retiro::findOrFail($id);

        return response()->json($retiro);
    }

    // Solicitar retiro simulado
    public function store(Request $request)
    {
        abort_unless(app()->environment('local'), 403);

        $datos = $request->validate([
            'conductor_id' => 'required|integer|min:1',
            'monto' => 'required|numeric|min:0.01|max:99999999.99',
        ]);

        $retiro = Retiro::create([
            'conductor_id' => $datos['conductor_id'],
            'monto' => $datos['monto'],
            'estado' => 'pendiente',
        ]);

        return response()->json([
            'message' => 'Retiro solicitado correctamente',
            'retiro' => $retiro
        ], 201);
    }

    // Actualizar estado del retiro
    public function updateEstado(Request $request, $id)
    {
        abort_unless(app()->environment('local'), 403);

        $datos = $request->validate([
            'estado' => 'required|in:aprobado,pagado,rechazado',
        ]);

        $retiro = Retiro::findOrFail($id);

        $transiciones = [
            'pendiente' => ['aprobado', 'rechazado'],
            'aprobado' => ['pagado'],
        ];

        if (!in_array(
            $datos['estado'],
            $transiciones[$retiro->estado] ?? []
        )) {
            return response()->json([
                'message' => 'Cambio de estado no permitido'
            ], 400);
        }

        $retiro->update([
            'estado' => $datos['estado'],
        ]);

        return response()->json([
            'message' => 'Estado del retiro actualizado',
            'retiro' => $retiro
        ]);
    }
}
