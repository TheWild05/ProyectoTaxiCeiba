<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calificacion;
use App\Models\Cupon;
use App\Models\Tarifa;
use App\Models\Viaje;
use App\Services\CobroViaje;
use App\Services\AsignacionViaje;
use App\Services\NotificacionViaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ViajeController extends Controller
{
    // HISTORIAL DE VIAJES DEL PASAJERO
    public function index(Request $request)
    {
        $viajes = Viaje::with($this->relacionesSeguimiento())
            ->where('pasajero_id', $request->user()->id)
            ->latest()
            ->get();

        $historial = $viajes->map(function ($viaje) {
            return $this->formatearViaje($viaje);
        });

        return response()->json($historial);
    }

    // CONSULTAR Y DAR SEGUIMIENTO A UN VIAJE
    public function show(Request $request, $id)
    {
        $viaje = Viaje::where('pasajero_id', $request->user()->id)
            ->findOrFail($id);

        $estadoAsignacion = null;

        if ($viaje->estado === 'solicitado') {

            $oferta = app(AsignacionViaje::class)
                ->actualizar($viaje);

            $estadoAsignacion = !empty($oferta['conductor_id'])
                ? 'esperando_respuesta'
                : 'buscando_conductor';

            $viaje->refresh();
        }

        if ($viaje->estado !== 'solicitado') {
            $estadoAsignacion = null;
        }

        $viaje->load($this->relacionesSeguimiento());

        return response()->json([
            ...$this->formatearViaje($viaje),
            'estado_asignacion' => $estadoAsignacion,
        ]);
    }

    // RELACIONES NECESARIAS PARA EL SEGUIMIENTO
    private function relacionesSeguimiento(): array
    {
        return [
            'pasajero:id,nombre',

            'conductor:id,usuario_id,latitud,longitud,ubicacion_actualizada_en',

            'conductor.usuario:id,nombre',

            'vehiculo:id,marca,modelo,anio,color,placa',
        ];
    }

    // ORGANIZAR LOS DATOS DEL VIAJE
    private function formatearViaje(Viaje $viaje): array
    {
        $conductor = $viaje->conductor;
        $vehiculo = $viaje->vehiculo;

        $viajeActivo = in_array($viaje->estado, [
            'aceptado',
            'en_camino',
            'en_curso',
        ]);

        $ubicacion = null;
        $distanciaRestante = null;
        $tiempoEstimado = null;
        $objetivoLlegada = null;

        // MOSTRAR UBICACION SOLO DURANTE VIAJES ACTIVOS
        if (
            $viajeActivo &&
            $conductor &&
            $conductor->latitud !== null &&
            $conductor->longitud !== null
        ) {

            $ubicacion = [
                'latitud' => (float) $conductor->latitud,
                'longitud' => (float) $conductor->longitud,
                'actualizada_en' => $conductor->ubicacion_actualizada_en,
            ];

            // SI EL VIAJE YA INICIO, CALCULAR HASTA EL DESTINO
            if ($viaje->estado === 'en_curso') {

                $latitudObjetivo = (float) $viaje->destino_latitud;
                $longitudObjetivo = (float) $viaje->destino_longitud;

                $objetivoLlegada = 'destino';

            } else {

                // SI NO HA INICIADO, CALCULAR HASTA EL PASAJERO
                $latitudObjetivo = (float) $viaje->origen_latitud;
                $longitudObjetivo = (float) $viaje->origen_longitud;

                $objetivoLlegada = 'origen';
            }

            $distanciaRestante = $this->calcularDistancia(
                (float) $conductor->latitud,
                (float) $conductor->longitud,
                $latitudObjetivo,
                $longitudObjetivo
            );

            // VELOCIDAD PROMEDIO ESTIMADA DE 25 KM/H
            $tiempoEstimado = (int) ceil(
                ($distanciaRestante / 25) * 60
            );

            // SI EL CONDUCTOR YA REGISTRO SU LLEGADA
            if (
                $viaje->estado === 'en_camino' &&
                $viaje->llegada_en !== null
            ) {
                $tiempoEstimado = 0;
                $distanciaRestante = 0;
            }
        }

        return [
            ...$viaje->attributesToArray(),

            'pasajero' => $viaje->pasajero,

            'conductor' => $conductor ? [
                'id' => $conductor->id,
                'nombre' => $conductor->usuario?->nombre,
                'ubicacion' => $ubicacion,
            ] : null,

            'vehiculo' => $vehiculo ? [
                'id' => $vehiculo->id,
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
                'anio' => $vehiculo->anio,
                'color' => $vehiculo->color,
                'placa' => $vehiculo->placa,
            ] : null,

            'distancia_restante_km' => $distanciaRestante !== null
                ? round($distanciaRestante, 2)
                : null,

            'tiempo_estimado_llegada_minutos' => $tiempoEstimado,

            'objetivo_llegada' => $objetivoLlegada,

            // El pasajero ya califico este viaje
            'calificado' => Calificacion::where('viaje_id', $viaje->id)
                ->where('calificador_id', $viaje->pasajero_id)
                ->exists(),
        ];
    }

    // CALCULAR DISTANCIA ENTRE DOS COORDENADAS
    private function calcularDistancia(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {

        $radioTierra = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;

        $a = max(0, min(1, $a));

        $c = 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        return $radioTierra * $c;
    }

    // ESTIMAR PRECIO DEL VIAJE
    public function estimar(Request $request)
    {
        $datos = $request->validate([
            'distancia_km' => 'required|numeric|min:0.1|max:1000',
            'minutos' => 'nullable|integer|min:1',
            'codigo' => 'nullable|string|max:30',
        ]);

        $tarifa = Tarifa::actual();

        if (!$tarifa) {
            return response()->json([
                'message' => 'No hay una tarifa configurada',
            ], 503);
        }

        $calculo = $tarifa->calcular(
            $datos['distancia_km'],
            $datos['minutos'] ?? null
        );

        $descuento = 0;

        // SI MANDA UN CUPON, SE MUESTRA CUANTO SE DESCUENTA
        if (!empty($datos['codigo'])) {
            $cupon = Cupon::where('codigo', strtoupper(trim($datos['codigo'])))->first();
            $problema = $cupon ? $cupon->problema() : 'El cupón no es válido';

            if ($problema) {
                return response()->json(['message' => $problema], 422);
            }

            $descuento = $cupon->descuentoDe($calculo['precio']);
        }

        return response()->json([
            'distancia_km' => $datos['distancia_km'],
            'precio_por_km' => $tarifa->precio_por_km,
            'precio' => $calculo['precio'],
            'descuento' => $descuento,
            'precio_final' => round($calculo['precio'] - $descuento, 2),
            'nocturno' => $calculo['nocturno'],
        ]);
    }

    // SOLICITAR UN VIAJE
    public function store(Request $request)
    {
        $datos = $request->validate([
            'origen_texto' => 'required|string|max:200',
            'origen_latitud' => 'required|numeric|between:-90,90',
            'origen_longitud' => 'required|numeric|between:-180,180',
            'destino_texto' => 'required|string|max:200',
            'destino_latitud' => 'required|numeric|between:-90,90',
            'destino_longitud' => 'required|numeric|between:-180,180',
            'distancia_km' => 'required|numeric|min:0.1|max:1000',
            'minutos' => 'nullable|integer|min:1',
            'codigo' => 'nullable|string|max:30',
        ]);

        // UN PASAJERO NO PUEDE TENER DOS VIAJES ACTIVOS
        $viajeActivo = Viaje::where('pasajero_id', $request->user()->id)
            ->whereIn('estado', [
                'solicitado',
                'aceptado',
                'en_camino',
                'en_curso',
            ])->exists();

        if ($viajeActivo) {
            return response()->json([
                'message' => 'Ya tienes un viaje activo',
            ], 409);
        }

        // SIN TARJETA GUARDADA NO SE PUEDE PEDIR UN VIAJE
        if (!$request->user()->metodosPago()->exists()) {
            return response()->json([
                'message' => 'Agrega una tarjeta para poder pedir un viaje',
                'sin_tarjeta' => true,
            ], 422);
        }

        // LA RUTA NUNCA ES MAS CORTA QUE LA LINEA RECTA
        $lineaRecta = $this->calcularDistancia(
            (float) $datos['origen_latitud'],
            (float) $datos['origen_longitud'],
            (float) $datos['destino_latitud'],
            (float) $datos['destino_longitud']
        );

        if ($datos['distancia_km'] < $lineaRecta * 0.95) {
            return response()->json([
                'message' => 'La distancia no coincide con el origen y el destino',
            ], 422);
        }

        $tarifa = Tarifa::actual();

        if (!$tarifa) {
            return response()->json([
                'message' => 'No hay una tarifa configurada',
            ], 503);
        }

        $calculo = $tarifa->calcular(
            $datos['distancia_km'],
            $datos['minutos'] ?? null
        );

        $codigo = $datos['codigo'] ?? null;

        unset($datos['minutos'], $datos['codigo']);

        $viaje = DB::transaction(function () use ($request, $datos, $calculo, $codigo) {

            $cupon = null;
            $descuento = 0;

            // EL CUPON SE REVISA DENTRO DE LA TRANSACCION PARA NO PASARSE DE LOS USOS
            if ($codigo) {
                $cupon = Cupon::where('codigo', strtoupper(trim($codigo)))
                    ->lockForUpdate()
                    ->first();

                $problema = $cupon ? $cupon->problema() : 'El cupón no es válido';

                if ($problema) {
                    abort(422, $problema);
                }

                $descuento = $cupon->descuentoDe($calculo['precio']);
                $cupon->increment('usos_actuales');
            }

            // EL DESCUENTO LO ASUME LA PLATAFORMA, LA GANANCIA DEL CONDUCTOR NO CAMBIA
            $precio = round($calculo['precio'] - $descuento, 2);

            return Viaje::create([
                ...$datos,
                'pasajero_id' => $request->user()->id,
                'cupon_id' => $cupon?->id,
                'precio' => $precio,
                'descuento' => $descuento,
                'comision_plataforma' => round($precio - $calculo['ganancia'], 2),
                'ganancia_conductor' => $calculo['ganancia'],
                'estado' => 'solicitado',
            ]);
        });

        // BUSCAR CONDUCTOR AUTOMATICAMENTE
        $oferta = app(AsignacionViaje::class)
            ->actualizar($viaje);

        $estadoAsignacion = !empty($oferta['conductor_id'])
            ? 'esperando_respuesta'
            : 'buscando_conductor';

        $viaje->refresh();

        return response()->json([
            'message' => 'Viaje solicitado correctamente',
            'viaje' => $viaje,
            'estado_asignacion' => $viaje->estado === 'solicitado'
                ? $estadoAsignacion
                : null,
        ], 201);
    }

    // CONSULTAR EL VIAJE ACTIVO DEL CONDUCTOR
    public function viajeActual(Request $request)
    {
        $conductor = $request->user()->conductor;

        if (!$conductor ||
            $conductor->estado_aprobacion !== 'aprobado') {

            return response()->json([
                'message' => 'Conductor no autorizado',
            ], 403);
        }

        $viaje = Viaje::with('pasajero:id,nombre')
            ->where('conductor_id', $conductor->id)
            ->whereIn('estado', [
                'aceptado',
                'en_camino',
                'en_curso',
            ])
            ->latest('aceptado_en')
            ->first();

        if (!$viaje) {
            return response()->json([
                'viaje' => null,
            ], 200);
        }

        return response()->json([
            'viaje' => [
                'id' => $viaje->id,
                'estado' => $viaje->estado,
                'pasajero' => $viaje->pasajero?->nombre,
                'origen_texto' => $viaje->origen_texto,
                'origen_latitud' => (float) $viaje->origen_latitud,
                'origen_longitud' => (float) $viaje->origen_longitud,
                'destino_texto' => $viaje->destino_texto,
                'destino_latitud' => (float) $viaje->destino_latitud,
                'destino_longitud' => (float) $viaje->destino_longitud,
                'distancia_km' => (float) $viaje->distancia_km,
                'precio' => (float) $viaje->precio,
                'ganancia_conductor' => (float) $viaje->ganancia_conductor,
                'aceptado_en' => $viaje->aceptado_en,
                'llegada_en' => $viaje->llegada_en,
                'iniciado_en' => $viaje->iniciado_en,
            ],
        ], 200);
    }

    // REGISTRAR LLEGADA DEL CONDUCTOR
    public function registrarLlegada(Request $request, $id)
    {
        $conductor = $request->user()->conductor;

        if (!$conductor ||
            $conductor->estado_aprobacion !== 'aprobado') {

            return response()->json([
                'message' => 'Conductor no autorizado',
            ], 403);
        }

        return DB::transaction(function () use ($conductor, $id) {

            $viaje = Viaje::where('conductor_id', $conductor->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($viaje->estado !== 'en_camino') {

                return response()->json([
                    'message' => 'El viaje debe estar en camino',
                ], 409);
            }

            if ($viaje->llegada_en !== null) {

                return response()->json([
                    'message' => 'La llegada ya fue registrada',
                    'viaje' => $viaje,
                ], 200);
            }

            $viaje->llegada_en = now();
            $viaje->save();

            app(NotificacionViaje::class)
                ->enviar($viaje, 'llegada');

            return response()->json([
                'message' => 'Llegada registrada correctamente',
                'viaje' => $viaje,
            ], 200);
        });
    }

    // CAMBIAR ESTADO DEL VIAJE
    public function updateEstado(Request $request, $id)
    {
        $datos = $request->validate([
            'estado' => 'required|in:en_camino,en_curso,finalizado',
        ]);

        $conductor = $request->user()->conductor;

        if (!$conductor ||
            $conductor->estado_aprobacion !== 'aprobado') {

            return response()->json([
                'message' => 'Conductor no autorizado',
            ], 403);
        }

        $viaje = DB::transaction(function () use (
            $conductor,
            $datos,
            $id
        ) {

            $viaje = Viaje::where('conductor_id', $conductor->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if (
                $viaje->estado === 'finalizado' &&
                $datos['estado'] === 'finalizado'
            ) {
                return $viaje;
            }

            $transiciones = [
                'aceptado' => 'en_camino',
                'en_camino' => 'en_curso',
                'en_curso' => 'finalizado',
            ];

            if (
                ($transiciones[$viaje->estado] ?? null)
                !== $datos['estado']
            ) {
                abort(422, 'Cambio de estado no permitido');
            }

            $viaje->estado = $datos['estado'];

            $notificarLlegada = false;

            // REGISTRAR INICIO DEL VIAJE
            if ($datos['estado'] === 'en_curso') {

                if ($viaje->llegada_en === null) {
                    $viaje->llegada_en = now();
                    $notificarLlegada = true;
                }

                $viaje->iniciado_en = now();
            }

            // REGISTRAR FINALIZACION
            if ($datos['estado'] === 'finalizado') {
                $viaje->finalizado_en = now();
            }

            $viaje->save();

            if ($notificarLlegada) {

                app(NotificacionViaje::class)
                    ->enviar($viaje, 'llegada');
            }

            if ($viaje->estado === 'finalizado') {

                app(NotificacionViaje::class)
                    ->enviar($viaje, 'finalizado');
            }

            return $viaje;
        });

        $respuesta = [
            'message' => 'Estado actualizado correctamente',
            'viaje' => $viaje,
        ];

        // COBRO AUTOMATICO AL FINALIZAR
        if ($viaje->estado === 'finalizado') {

            $cobro = app(CobroViaje::class)->cobrar($viaje);

            $respuesta['pago'] = $cobro['pago'];
            $respuesta['mensaje_pago'] = $cobro['mensaje'];
        }

        return response()->json($respuesta);
    }

    // CANCELAR VIAJE DESDE EL PASAJERO
    public function cancelar(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $viaje = Viaje::where(
                'pasajero_id',
                $request->user()->id
            )->lockForUpdate()->findOrFail($id);

            if (!in_array($viaje->estado, [
                'solicitado',
                'aceptado',
                'en_camino',
            ])) {
                return response()->json([
                    'message' => 'No se puede cancelar este viaje',
                ], 400);
            }

            $viaje->update([
                'estado' => 'cancelado',
                'cancelado_en' => now(),
                'cancelado_por' => 'pasajero',
                'comision_plataforma' => null,
                'ganancia_conductor' => null,
            ]);

            Cupon::devolverUso($viaje);

            return response()->json([
                'message' => 'Viaje cancelado correctamente',
                'viaje' => $viaje,
            ]);
        });
    }

    // CANCELAR VIAJE DESDE EL CONDUCTOR
    public function cancelarConductor(Request $request, $id)
    {
        $conductor = $request->user()->conductor;

        if (!$conductor) {
            return response()->json([
                'message' => 'Conductor no autorizado',
            ], 403);
        }

        return DB::transaction(function () use ($conductor, $id) {

            $viaje = Viaje::where('conductor_id', $conductor->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if (!in_array($viaje->estado, [
                'aceptado',
                'en_camino',
            ])) {
                return response()->json([
                    'message' => 'No puedes cancelar este viaje en su estado actual',
                ], 409);
            }

            $viaje->update([
                'estado' => 'cancelado',
                'cancelado_en' => now(),
                'cancelado_por' => 'conductor',
                'comision_plataforma' => null,
                'ganancia_conductor' => null,
            ]);

            Cupon::devolverUso($viaje);

            app(NotificacionViaje::class)
                ->enviar($viaje, 'cancelado_conductor');

            return response()->json([
                'message' => 'Viaje cancelado correctamente por el conductor',
                'viaje' => $viaje,
            ], 200);
        });
    }
}