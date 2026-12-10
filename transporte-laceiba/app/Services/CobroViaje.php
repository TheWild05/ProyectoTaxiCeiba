<?php

namespace App\Services;

use App\Mail\ReciboViaje;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Viaje;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CobroViaje
{
    public function __construct(private PasarelaSimulada $pasarela)
    {
    }

    // Cobra un viaje finalizado. Si no se indica tarjeta se usa la predeterminada.
    // Devuelve el pago (o null si el pasajero no tiene tarjeta) y un mensaje.
    public function cobrar(Viaje $viaje, ?MetodoPago $tarjeta = null): array
    {
        $yaPagado = Pago::where('viaje_id', $viaje->id)->whereIn('estado', ['aprobado', 'reembolsado'])->first();

        if ($yaPagado) {
            return ['pago' => $yaPagado, 'mensaje' => 'El viaje ya estaba pagado'];
        }

        $tarjeta ??= $viaje->pasajero->metodosPago()->orderByDesc('predeterminada')->first();

        if (!$tarjeta) {
            return ['pago' => null, 'mensaje' => 'El pasajero no tiene una tarjeta guardada'];
        }

        // Cada intento queda como un pago, asi se ve el historial de los que fallaron
        $pago = Pago::create([
            'viaje_id' => $viaje->id,
            'metodo_pago_id' => $tarjeta->id,
            'monto' => $viaje->precio,
            'estado' => 'pendiente',
        ]);

        $resultado = $this->pasarela->cobrar($tarjeta->token_simulado, (float) $viaje->precio);

        $pago->referencia_transaccion = $resultado['referencia'];
        $pago->estado = $resultado['aprobado'] ? 'aprobado' : 'fallido';

        if ($resultado['aprobado']) {
            $pago->pagado_en = now();
        }

        $pago->save();

        if ($resultado['aprobado']) {
            $this->enviarRecibo($pago);
        }

        return ['pago' => $pago, 'mensaje' => $resultado['mensaje']];
    }

    private function enviarRecibo(Pago $pago): void
    {
        $correo = $pago->viaje->pasajero->email;

        // Hay pasajeros que se registraron solo con telefono
        if (!$correo) {
            return;
        }

        try {
            Mail::to($correo)->send(new ReciboViaje($pago));
        } catch (\Throwable $e) {
            // Que falle el correo no debe deshacer un pago aprobado
            Log::warning('No se pudo enviar el recibo del pago ' . $pago->id . ': ' . $e->getMessage());
        }
    }
}
