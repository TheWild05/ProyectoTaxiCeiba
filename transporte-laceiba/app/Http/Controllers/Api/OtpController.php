<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class OtpController extends Controller
{
    // Generar código OTP
    public function sendOtp(Request $request)
    {
        // Solo disponible para pruebas locales
        abort_unless(app()->environment('local'), 503);

        $datos = $request->validate([
            'telefono' => 'required|regex:/^\+504[0-9]{8}$/',
        ]);

        $telefono = $datos['telefono'];

        $usuario = User::where('telefono', $telefono)
            ->where('rol', 'pasajero')
            ->where('estado', 'activo')
            ->first();

        if (!$usuario) {
            return response()->json([
                'message' => 'No se pudo enviar el código',
            ], 422);
        }

        $codigo = (string) random_int(100000, 999999);

        Cache::put('otp_' . $telefono, [
            'codigo' => Hash::make($codigo),
            'intentos' => 0,
            'expira' => now()->addMinutes(5)->timestamp,
        ], now()->addMinutes(5));

        return response()->json([
            'message' => 'Código OTP generado para pruebas',
            'codigo_prueba' => $codigo,
            'expiracion_segundos' => 300,
        ], 200);
    }

    // Verificar código OTP
    public function verifyOtp(Request $request)
    {
        abort_unless(app()->environment('local'), 503);

        $datos = $request->validate([
            'telefono' => 'required|regex:/^\+504[0-9]{8}$/',
            'codigo' => 'required|digits:6',
        ]);

        $telefono = $datos['telefono'];
        $clave = 'otp_' . $telefono;

        return Cache::lock('lock_' . $clave, 10)
            ->block(3, function () use ($datos, $telefono, $clave) {

                $otp = Cache::get($clave);

                if (!$otp || now()->timestamp >= $otp['expira']) {
                    Cache::forget($clave);

                    return response()->json([
                        'message' => 'El código ha expirado o no existe',
                    ], 422);
                }

                if (!Hash::check(
                    (string) $datos['codigo'],
                    $otp['codigo']
                )) {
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

                $usuario = User::where('telefono', $telefono)
                    ->where('rol', 'pasajero')
                    ->where('estado', 'activo')
                    ->first();

                Cache::forget($clave);

                if (!$usuario) {
                    return response()->json([
                        'message' => 'Acceso no autorizado',
                    ], 403);
                }

                $token = $usuario->createToken(
                    'token-pasajero',
                    ['pasajero']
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
