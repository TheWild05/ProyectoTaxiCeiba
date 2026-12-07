<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo del viaje #{{ $pago->viaje_id }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; max-width: 520px; margin: 0 auto;">
    <h2>Recibo del viaje #{{ $pago->viaje_id }}</h2>

    <p>Hola {{ $pago->viaje->pasajero->nombre }}, este es el comprobante de tu viaje.</p>

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="padding: 6px 0;">Fecha</td>
            <td style="text-align: right;">{{ $pago->pagado_en->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Origen</td>
            <td style="text-align: right;">{{ $pago->viaje->origen_texto }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Destino</td>
            <td style="text-align: right;">{{ $pago->viaje->destino_texto }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Distancia</td>
            <td style="text-align: right;">{{ number_format($pago->viaje->distancia_km, 1) }} km</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Tarjeta</td>
            <td style="text-align: right;">{{ $pago->metodoPago->marca }} terminada en {{ $pago->metodoPago->ultimos_cuatro }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Referencia</td>
            <td style="text-align: right;">{{ $pago->referencia_transaccion }}</td>
        </tr>
        <tr style="border-top: 1px solid #999; font-weight: bold;">
            <td style="padding: 10px 0;">Total pagado</td>
            <td style="text-align: right;">L {{ number_format($pago->monto, 2) }}</td>
        </tr>
    </table>

    <p style="font-size: 13px; color: #666;">Transporte La Ceiba</p>
</body>
</html>
