# Lista de pruebas por pantalla

Probar cada pantalla en el navegador con ancho de 375 px (modo celular) y en escritorio.
En todas: sin internet debe salir un mensaje de conexión, y con la sesión vencida debe volver a Login.

## Pasajero

**Login / Registro**
- Entrar con correo y con teléfono. Datos malos muestran el mensaje del servidor.
- Enlaces "Crear cuenta" y "Quiero ser conductor".

**Inicio**
- Pasajero sin viaje: botón "Pedir viaje". Con viaje activo: aviso con "Ver viaje".
- El botón Avisos muestra cuántas notificaciones no se han leído.
- Conductor: botón "Ir a mi panel de conductor". "Salir" cierra la sesión.

**Buscar (pedir viaje)**
- Usar mi ubicación y elegir punto en el mapa. Buscar un destino por nombre.
- Punto fuera de La Ceiba: avisa y no deja pedir.
- Se ve la distancia, los minutos, los conductores cerca (sin nombre ni placa) y la tarifa.
- Cupón válido baja el precio; cupón vencido o inexistente muestra el error.
- Pedir con un viaje activo: mensaje y botón "Ver mi viaje".

**EsperaViaje**
- Mientras busca: chip naranja y barra de progreso, sin datos del conductor.
- Al aceptar: nombre, vehículo y tiempo de llegada. La marca del conductor se mueve.
- Cancelar con confirmación. Al finalizar: botón "Calificar viaje".

**MisViajes**
- Lista con fecha, estado, origen, destino y monto. Lista vacía con botón "Pedir viaje".
- Finalizados: Calificar y Reclamar.

**CalificarViaje**
- No deja enviar sin elegir de 1 a 5. Comentario máximo 500.
- Calificar dos veces muestra "Ya calificaste este viaje".

**CompartirViaje / Seguimiento**
- Copiar enlace, WhatsApp y otras aplicaciones.
- El enlace abre Seguimiento sin iniciar sesión y muestra el viaje en el mapa.
- Al terminar el viaje el enlace dice que ya no está disponible.
- Emergencia pide confirmación; fuera de un viaje activo muestra el aviso.

**Tarjetas (Pagos)**
- Agregar tarjeta válida (4242 4242 4242 4242). Número inválido o vencida muestra el error.
- Cambiar la predeterminada y eliminar con confirmación.
- Recibos: viajes pendientes de pago con botón Pagar y lista de pagos.

**Notificaciones**
- Lista, marcar todas como leídas, cargar más. Al tocar una abre el viaje.

**Reclamos**
- Solo deja elegir viajes finalizados. Tipo y descripción obligatorios.
- La lista muestra estado, respuesta y reembolso.

## Conductor

**RegistroConductor**
- Sin archivos o con archivos de más de 5 MB avisa antes de enviar.
- Registro completo muestra el mensaje de éxito.

**InicioConductor**
- Cuenta sin aprobar: mensaje de revisión.
- Interruptor de disponible. Al activarlo se ve la ubicación en el mapa.
- Sin GPS: tocar el mapa marca la ubicación.
- Con viaje activo: "Continuar viaje en curso".

**Solicitudes**
- Llega una solicitud con contador de 30 s que baja cada segundo y se quita al llegar a 0.
- Tocar la solicitud dibuja la ruta. Aceptar lleva a ViajeConductor. Rechazar la quita.
- Antes de aceptar no se ven datos personales del pasajero.

**ViajeConductor**
- Botones en orden: Ir a recoger, Llegué al punto, Iniciar viaje, Finalizar viaje.
- Ruta punteada hasta el pasajero y ruta azul hasta el destino. Enlace a Google Maps.
- Cancelar solo antes de iniciar. Si el pasajero cancela, avisa que el viaje ya no está activo.
- Al finalizar: ganancia, estado del pago y botón "Calificar al pasajero".

**Ganancias**
- Hoy, semana y total. Historial con "Cargar más".

**Retiros**
- Guardar cuenta (número de 6 a 20 dígitos). Solo se muestran los últimos 4 dígitos.
- Retiro mayor al saldo no se deja pedir. Retiro válido aparece como Pendiente.

## Prueba de carga

```
TOKEN=<token de un pasajero sin viaje activo> node pruebas/prueba-carga.mjs 20
```

Manda 20 consultas de tarifa y 20 pedidos de viaje al mismo tiempo con el mismo pasajero.
Resultado esperado: todas las tarifas en 200, un viaje creado (201) y 19 rechazados (409).
Al final cancela el viaje creado.
