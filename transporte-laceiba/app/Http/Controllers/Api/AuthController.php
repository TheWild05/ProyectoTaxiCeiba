<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Conductor;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    // REGISTRO DE PASAJEROS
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
            'usuario' => $usuario,
        ], 201);
    }

    // REGISTRO DE CONDUCTORES
    public function registerConductor(Request $request)
    {
        // Normalizar la placa antes de validarla
        if (is_string($request->input('placa'))) {
            $request->merge([
                'placa' => strtoupper(trim($request->input('placa'))),
            ]);
        }

        $datos = $request->validate([

            // DATOS DEL USUARIO
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:usuarios,email',
            'telefono' => [
                'nullable',
                'regex:/^\+504[0-9]{8}$/',
                'unique:usuarios,telefono',
            ],
            'password' => 'required|string|min:8|max:72|confirmed',

            // DOCUMENTOS DEL CONDUCTOR
            'dni_archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',

            'licencia_archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',

            'tarjeta_circulacion_archivo' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:5120',

            // DATOS DEL VEHICULO
            'marca' => 'required|string|max:50',
            'modelo' => 'required|string|max:50',
            'anio' => 'required|integer|min:1900|max:' . (now()->year + 1),
            'color' => 'required|string|max:30',
            'placa' => 'required|string|max:15|unique:vehiculos,placa',

            // FOTOGRAFIAS DEL VEHICULO
            'foto_vehiculo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',

            'foto_placa' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $archivos = [];

        try {

            $resultado = DB::transaction(function () use ($request, $datos, &$archivos) {

                // CREAR USUARIO CON ROL CONDUCTOR
                $usuario = User::create([
                    'nombre' => $datos['nombre'],
                    'email' => $datos['email'],
                    'telefono' => $datos['telefono'] ?? null,
                    'password' => Hash::make($datos['password']),
                    'rol' => 'conductor',
                    'estado' => 'activo',
                ]);

                // GUARDAR DOCUMENTOS EN ALMACENAMIENTO PRIVADO
                $campos = [
                    'dni_archivo',
                    'licencia_archivo',
                    'tarjeta_circulacion_archivo',
                    'foto_vehiculo',
                    'foto_placa',
                ];

                $documentos = [];

                foreach ($campos as $campo) {

                    $ruta = $request->file($campo)->store(
                        'conductores/' . $usuario->id . '/' . $campo,
                        'local'
                    );

                    if (!$ruta) {
                        throw new \RuntimeException(
                            'No se pudo guardar el documento'
                        );
                    }

                    $archivos[] = $ruta;
                    $documentos[$campo] = $ruta;
                }

                // CREAR PERFIL DEL CONDUCTOR
                $conductor = Conductor::create([
                    'usuario_id' => $usuario->id,
                    'dni_archivo' => $documentos['dni_archivo'],
                    'licencia_archivo' => $documentos['licencia_archivo'],
                    'tarjeta_circulacion_archivo' =>
                        $documentos['tarjeta_circulacion_archivo'],
                    'estado_aprobacion' => 'pendiente',
                    'disponible' => false,
                ]);

                // REGISTRAR VEHICULO
                $vehiculo = Vehiculo::create([
                    'conductor_id' => $conductor->id,
                    'marca' => $datos['marca'],
                    'modelo' => $datos['modelo'],
                    'anio' => $datos['anio'],
                    'color' => $datos['color'],
                    'placa' => $datos['placa'],
                    'foto_vehiculo' => $documentos['foto_vehiculo'],
                    'foto_placa' => $documentos['foto_placa'],
                    'activo' => true,
                ]);

                return [
                    'usuario_id' => $usuario->id,
                    'conductor_id' => $conductor->id,
                    'vehiculo_id' => $vehiculo->id,
                    'estado_aprobacion' => $conductor->estado_aprobacion,
                ];
            });

        } catch (\Throwable $e) {

            // Eliminar archivos si falla el registro
            if (!empty($archivos)) {
                Storage::disk('local')->delete($archivos);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Conductor registrado correctamente. Pendiente de aprobación.',
            'datos' => $resultado,
        ], 201);
    }

    // INICIAR SESION
    public function login(Request $request)
    {
        $datos = $request->validate([
            'email' => [
                'nullable',
                'required_without:telefono',
                'prohibited_with:telefono',
                'string',
                'max:150',
                function ($atributo, $valor, $fallar) {
                    if (
                        filter_var($valor, FILTER_VALIDATE_EMAIL) === false &&
                        preg_match('/^\+504[0-9]{8}$/', $valor) !== 1
                    ) {
                        $fallar('Ingresa un correo válido o un teléfono +504.');
                    }
                },
            ],
            'telefono' => [
                'nullable',
                'required_without:email',
                'prohibited_with:email',
                'string',
                'regex:/^\+504[0-9]{8}$/',
            ],
            'password' => 'required|string|max:72',
        ]);

        $identificador = $datos['telefono'] ?? $datos['email'];
        $buscarPorTelefono = isset($datos['telefono']) ||
            preg_match('/^\+504[0-9]{8}$/', $identificador) === 1;

        $usuario = User::where(
            $buscarPorTelefono ? 'telefono' : 'email',
            $identificador
        )->first();

        if (!$usuario || !Hash::check(
            $datos['password'],
            $usuario->password
        ) || $usuario->estado !== 'activo' ||
            !in_array($usuario->rol, ['pasajero', 'conductor'])) {
            return response()->json([
                'message' => 'Credenciales incorrectas o cuenta no disponible'
            ], 401);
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

    // CONSULTAR PERFIL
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

    // CERRAR SESION
    public function logout(Request $request)
    {
        // UN CONDUCTOR SIN SESION NO DEBE RECIBIR OFERTAS
        if ($request->user()->rol === 'conductor') {
            $request->user()->conductor?->update([
                'disponible' => false,
            ]);
        }

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente'
        ], 200);
    }
}