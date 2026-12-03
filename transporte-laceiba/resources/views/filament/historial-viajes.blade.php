@if ($viajes->isEmpty())
    <p>Este usuario todavía no tiene viajes.</p>
@else
    <table style="width: 100%; font-size: 0.875rem; border-collapse: collapse;">
        <thead>
            <tr style="text-align: left; border-bottom: 1px solid #9ca3af;">
                <th style="padding: 4px;">Fecha</th>
                <th style="padding: 4px;">Origen</th>
                <th style="padding: 4px;">Destino</th>
                <th style="padding: 4px;">Conductor</th>
                <th style="padding: 4px;">Estado</th>
                <th style="padding: 4px; text-align: right;">Monto</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($viajes as $viaje)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 4px;">{{ $viaje->created_at->format('d/m/Y H:i') }}</td>
                    <td style="padding: 4px;">{{ $viaje->origen_texto }}</td>
                    <td style="padding: 4px;">{{ $viaje->destino_texto }}</td>
                    <td style="padding: 4px;">{{ $viaje->conductor?->usuario?->nombre ?? 'Sin asignar' }}</td>
                    <td style="padding: 4px;">{{ $viaje->estado }}</td>
                    <td style="padding: 4px; text-align: right;">L {{ number_format($viaje->precio, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
