<x-filament-panels::page>
    @php($lista = $this->respaldos())

    <x-filament::section heading="Respaldos guardados">
        <p style="font-size: 13px; margin-bottom: 12px;">
            Se crea un respaldo automático todos los días a las 2:00 a. m. y se conservan los últimos
            {{ config('respaldos.conservar') }}. También puedes crear uno en cualquier momento con el botón de arriba.
        </p>

        @if (count($lista) === 0)
            <p>Todavía no hay respaldos.</p>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid rgba(128, 128, 128, 0.4);">
                        <th style="padding: 8px;">Archivo</th>
                        <th style="padding: 8px;">Fecha</th>
                        <th style="padding: 8px; text-align: right;">Tamaño</th>
                        <th style="padding: 8px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lista as $respaldo)
                        <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                            <td style="padding: 8px;">{{ $respaldo['nombre'] }}</td>
                            <td style="padding: 8px;">{{ $respaldo['fecha']->format('d/m/Y H:i') }}</td>
                            <td style="padding: 8px; text-align: right;">{{ $respaldo['tamano'] }}</td>
                            <td style="padding: 8px; text-align: right;">
                                <x-filament::button size="xs" wire:click="descargar('{{ $respaldo['nombre'] }}')">
                                    Descargar
                                </x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>

    <x-filament::section heading="Cómo restaurar un respaldo">
        <p style="font-size: 13px;">
            Con el servidor de MySQL encendido, ejecuta en una terminal (cambia el usuario, la base y la ruta del archivo):
        </p>
        <pre style="font-size: 13px; margin-top: 8px;">mysql -u root -p nombre_de_la_base &lt; storage/app/respaldos/respaldo_AAAA-MM-DD_HHMMSS.sql</pre>
    </x-filament::section>
</x-filament-panels::page>
