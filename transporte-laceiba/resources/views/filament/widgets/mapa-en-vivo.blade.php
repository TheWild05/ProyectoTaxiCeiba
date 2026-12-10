<x-filament-widgets::widget>
    <x-filament::section heading="Mapa en vivo">
        <div id="mapa-en-vivo" wire:ignore style="height: 480px; position: relative; z-index: 0;"></div>

        <p style="margin-top: 8px; font-size: 13px;">
            Verde: conductor disponible. Naranja: conductor en viaje.
            Línea azul: viaje en curso, con el destino en rojo. Se actualiza cada 10 segundos.
        </p>
    </x-filament::section>
</x-filament-widgets::widget>

@assets
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endassets

@script
<script>
    // El widget carga diferido: al correr este script el contenedor o Leaflet
    // pueden no estar listos todavía, así que se espera un momento.
    let intentos = 0;

    const esperar = setInterval(() => {
        const contenedor = document.getElementById('mapa-en-vivo');
        intentos++;

        if (contenedor && typeof L !== 'undefined') {
            clearInterval(esperar);
            iniciarMapa(contenedor);
        } else if (intentos > 150) {
            clearInterval(esperar);

            if (contenedor) {
                contenedor.textContent = 'No se pudo cargar el mapa. Revisa la conexión a internet.';
            }
        }
    }, 100);

    function iniciarMapa(contenedor) {
        // Centro de La Ceiba
        const mapa = L.map(contenedor, { minZoom: 12 }).setView([15.7835, -86.7822], 14);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(mapa);

        const capa = L.layerGroup().addTo(mapa);
        let primeraCarga = true;
        let temporizador = null;

        // Los textos se ponen con textContent para no insertar HTML de la base de datos
        const popup = (lineas) => {
            const nodo = document.createElement('div');

            lineas.forEach((linea) => {
                const fila = document.createElement('div');
                fila.textContent = linea;
                nodo.appendChild(fila);
            });

            return nodo;
        };

        const punto = (lat, lng, color, radio) => {
            return L.circleMarker([lat, lng], {
                radius: radio,
                color: '#ffffff',
                weight: 2,
                fillColor: color,
                fillOpacity: 1,
            });
        };

        const actualizar = async () => {
            // Si el usuario salió del dashboard, se detiene el refresco
            if (!document.body.contains(contenedor)) {
                clearInterval(temporizador);
                mapa.remove();
                return;
            }

            try {
                const datos = await $wire.puntos();
                const todos = [];

                capa.clearLayers();

                datos.viajes.forEach((viaje) => {
                    L.polyline(
                        [[viaje.origen_lat, viaje.origen_lng], [viaje.destino_lat, viaje.destino_lng]],
                        { color: '#1565c0', weight: 3, dashArray: '6' },
                    ).addTo(capa);

                    punto(viaje.destino_lat, viaje.destino_lng, '#c62828', 5)
                        .bindPopup(popup([
                            'Destino: ' + viaje.destino_texto,
                            'Origen: ' + viaje.origen_texto,
                            'Estado: ' + viaje.estado,
                        ]))
                        .addTo(capa);

                    todos.push([viaje.destino_lat, viaje.destino_lng]);
                });

                datos.conductores.forEach((conductor) => {
                    const color = conductor.en_viaje ? '#ef6c00' : '#2e7d32';

                    punto(conductor.lat, conductor.lng, color, 9)
                        .bindPopup(popup([
                            conductor.nombre,
                            conductor.en_viaje ? 'En viaje' : 'Disponible',
                        ]))
                        .addTo(capa);

                    todos.push([conductor.lat, conductor.lng]);
                });

                if (primeraCarga && todos.length) {
                    mapa.fitBounds(todos, { padding: [30, 30], maxZoom: 15 });
                }

                primeraCarga = false;
            } catch (e) {
                console.error(e);
            }
        };

        // El contenedor puede cambiar de tamaño al terminar de acomodarse el panel
        setTimeout(() => mapa.invalidateSize(), 300);

        actualizar();
        temporizador = setInterval(actualizar, 10000);
    }
</script>
@endscript
