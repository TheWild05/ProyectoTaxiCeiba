<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CodigoAcceso;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// CODIGO DE ACCESO: llega al correo o al telefono y sirve para iniciar sesion
class OtpController extends Controller
{
    // BUSCAR AL USUARIO POR CORREO O POR TELEFONO +504
    private function buscarUsuario(string $destino): ?User
    {
        $columna = str_contains($destino, '@') ? 'email' : 'telefono';

        return User::where($columna, $destino)
            ->whereIn('rol', ['pasajero', 'conductor'])
            ->where('estado', 'activo')
            ->first();
    }

    // EL DESTINO ES UN CORREO O UN TELEFONO +504
    private function reglaDestino(): array
    {
        return [
            'required',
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
        ];
    }

    private function enviarCodigo(User $usuario, string $destino, string $codigo): void
    {
        if (str_contains($destino, '@')) {
            try {
                Mail::to($destino)->send(new CodigoAcceso($usuario->nombre, $codigo));
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar el código a ' . $destino . ': ' . $e->getMessage());
            }

            return;
        }

        // El SMS y el WhatsApp son simulados: en pruebas el código queda en el log
        if (!app()->environment('production')) {
            Log::info('Código de acceso para ' . $destino . ': ' . $codigo);
        }
    }

    public function sendOtp(Request $request)
    {
        $datos = $request->validate([
            'destino' => $this->reglaDestino(),
        ]);

        $destino = strtolower($datos['destino']);

        // La respuesta es la misma exista o no la cuenta
        $respuesta = response()->json([
            'message' => 'Si la cuenta existe, enviamos un código. Vence en 5 minutos.',
            'expiracion_segundos' => 300,
        ], 200);

        $usuario = $this->buscarUsuario($destino);

        if (!$usuario) {
            return $respuesta;
        }

        $codigo = (string) random_int(100000, 999999);

        Cache::put('otp_' . $destino, [
            'codigo' => Hash::make($codigo),
            'intentos' => 0,
            'expira' => now()->addMinutes(5)->timestamp,
        ], now()->addMinutes(5));

        $this->enviarCodigo($usuario, $destino, $codigo);

        return $respuesta;
    }

    public function verifyOtp(Request $request)
    {
        $datos = $request->validate([
            'destino' => $this->reglaDestino(),
            'codigo' => 'required|digits:6',
        ]);

        $destino = strtolower($datos['destino']);
        $clave = 'otp_' . $destino;

        return Cache::lock('lock_' . $clave, 10)
            ->block(3, function () use ($datos, $destino, $clave) {

                $otp = Cache::get($clave);

                if (!$otp || now()->timestamp >= $otp['expira']) {
                    Cache::forget($clave);

                    return response()->json([
                        'message' => 'El código ha expirado o no existe',
                    ], 422);
                }

                if (!Hash::check((string) $datos['codigo'], $otp['codigo'])) {
                    $otp['intentos']++;

                    if ($otp['intentos'] >= 5) {
                        Cache::forget($clave);

                        return response()->json([
                            'message' => 'Límite de intentos alcanzado',
                        ], 429);
                    }

                    Cache::put(
                        $clave,
                        $otp,
                        max(1, $otp['expira'] - now()->timestamp)
                    );

                    return response()->json([
                        'message' => 'Código incorrecto',
                        'intentos_restantes' => 5 - $otp['intentos'],
                    ], 422);
                }

                $usuario = $this->buscarUsuario($destino);

                // Un código sirve una sola vez
                Cache::forget($clave);

                if (!$usuario) {
                    return response()->json([
                        'message' => 'Acceso no autorizado',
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
                    'token_type' => 'Bearer',
                ], 200);
            });
    }
}
