<x-filament-panels::page>
    @php($d = $this->datos())

    <x-filament::section heading="Periodo">
        <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end;">
            <div style="min-width: 220px;">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="periodo">
                        <option value="hoy">Hoy</option>
                        <option value="semana">Esta semana</option>
                        <option value="mes">Este mes</option>
                        <option value="mes_pasado">Mes pasado</option>
                        <option value="anio">Este año</option>
                        <option value="rango">Rango de fechas</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            @if ($periodo === 'rango')
                <div>
                    <label style="font-size: 13px;">Desde</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="desde" />
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label style="font-size: 13px;">Hasta</label>
                    <x-filament::input.wrapper>
                        <x-filament::input type="date" wire:model.live="hasta" />
                    </x-filament::input.wrapper>
                </div>
            @endif
        </div>

        <p style="margin-top: 12px; font-size: 13px;">
            Del {{ $d['inicio']->format('d/m/Y') }} al {{ $d['fin']->format('d/m/Y') }}.
            Solo se cuentan viajes finalizados y cobrados.
        </p>
    </x-filament::section>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        <x-filament::section>
            <p style="font-size: 13px;">Viajes cobrados</p>
            <p style="font-size: 26px; font-weight: 600;">{{ $d['viajes'] }}</p>
        </x-filament::section>

        <x-filament::section>
            <p style="font-size: 13px;">Ingresos totales</p>
            <p style="font-size: 26px; font-weight: 600;">L {{ number_format($d['ingresos'], 2) }}</p>
        </x-filament::section>

        <x-filament::section>
            <p style="font-size: 13px;">Comisión de la plataforma</p>
            <p style="font-size: 26px; font-weight: 600;">L {{ number_format($d['comision'], 2) }}</p>
        </x-filament::section>

        <x-filament::section>
            <p style="font-size: 13px;">Ganancia de los conductores</p>
            <p style="font-size: 26px; font-weight: 600;">L {{ number_format($d['ganancia'], 2) }}</p>
        </x-filament::section>

        <x-filament::section>
            <p style="font-size: 13px;">Reembolsos del periodo</p>
            <p style="font-size: 26px; font-weight: 600;">L {{ number_format($d['reembolsos'], 2) }}</p>
        </x-filament::section>

        <x-filament::section>
            <p style="font-size: 13px;">Ingreso neto de la plataforma</p>
            <p style="font-size: 26px; font-weight: 600;">L {{ number_format($d['neto'], 2) }}</p>
            <p style="font-size: 12px;">Comisión menos reembolsos</p>
        </x-filament::section>
    </div>

    <x-filament::section :heading="$d['porMes'] ? 'Detalle por mes' : 'Detalle por día'">
        @if ($d['filas']->isEmpty())
            <p>No hay viajes cobrados en este periodo.</p>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid rgba(128, 128, 128, 0.4);">
                        <th style="padding: 8px;">{{ $d['porMes'] ? 'Mes' : 'Fecha' }}</th>
                        <th style="padding: 8px; text-align: right;">Viajes</th>
                        <th style="padding: 8px; text-align: right;">Ingresos</th>
                        <th style="padding: 8px; text-align: right;">Comisión</th>
                        <th style="padding: 8px; text-align: right;">Conductores</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($d['filas'] as $fila)
                        <tr style="border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                            <td style="padding: 8px;">{{ $fila['etiqueta'] }}</td>
                            <td style="padding: 8px; text-align: right;">{{ $fila['viajes'] }}</td>
                            <td style="padding: 8px; text-align: right;">L {{ number_format($fila['ingresos'], 2) }}</td>
                            <td style="padding: 8px; text-align: right;">L {{ number_format($fila['comision'], 2) }}</td>
                            <td style="padding: 8px; text-align: right;">L {{ number_format($fila['ganancia'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="font-weight: 600;">
                        <td style="padding: 8px;">Total</td>
                        <td style="padding: 8px; text-align: right;">{{ $d['viajes'] }}</td>
                        <td style="padding: 8px; text-align: right;">L {{ number_format($d['ingresos'], 2) }}</td>
                        <td style="padding: 8px; text-align: right;">L {{ number_format($d['comision'], 2) }}</td>
                        <td style="padding: 8px; text-align: right;">L {{ number_format($d['ganancia'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
