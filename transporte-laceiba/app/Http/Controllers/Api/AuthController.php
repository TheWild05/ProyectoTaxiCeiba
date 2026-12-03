<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
    $datos = $request->validate([
        'nombre' => 'required|string|max:100',

        'email' => 'nullable|required_without:telefono|email|max:150|unique:usuarios,email',

        'telefono' => [
            'nullable',
            'required_without:email',
            'regex:/^\+504[0-9]{8}$/',
            'unique:usuarios,telefono'
        ],

        'password' => 'required|string|min:8|max:72|confirmed',
    ]);

    $usuario = User::create([
        'nombre' => $datos['nombre'],
        'email' => $datos['email'] ?? null,
        'telefono' => $datos['telefono'] ?? null,
        'password' => Hash::make($datos['password']),
        'rol' => 'pasajero',
        'estado' => 'activo',
    ]);

    return response()->json([
        'message' => 'Pasajero registrado correctamente',
        'usuario' => $usuario
    ], 201);
}

    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|max:72',
        ]);

        $usuario = User::where('email', $datos['email'])->first();

        if (!$usuario || !Hash::check(
            $datos['password'],
            $usuario->password
        )) {
            return response()->json([
                'message' => 'Credenciales incorrectas'
            ], 401);
        }

        if ($usuario->estado !== 'activo') {
            return response()->json([
                'message' => 'La cuenta está bloqueada'
            ], 403);
        }

        if (!in_array($usuario->rol, ['pasajero', 'conductor'])) {
            return response()->json([
                'message' => 'Esta cuenta no puede iniciar sesión aquí'
            ], 403);
        }

        $token = $usuario->createToken(
            'token-' . $usuario->rol,
            [$usuario->rol]
        )->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso',
            'usuario' => $usuario,
            'token' => $token,
            'token_type' => 'Bearer'
        ], 200);
    }

    public function profile(Request $request)
    {
        $usuario = $request->user();

        if ($usuario->estado !== 'activo' ||
            !in_array($usuario->rol, ['pasajero', 'conductor'])) {
            return response()->json([
                'message' => 'Acceso no autorizado'
            ], 403);
        }

        return response()->json([
            'usuario' => $usuario
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente'
        ], 200);
    }
}
