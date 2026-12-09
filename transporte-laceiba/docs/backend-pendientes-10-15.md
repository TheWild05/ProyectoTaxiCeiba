# Backend: pendientes 10–15

Este documento describe los cambios de API y las dependencias que deben quedar resueltas antes de validar el flujo completo. No se modificaron modelos, migraciones, Filament ni archivos `.env`.

## Endpoints

| Método y ruta | Acceso | Solicitud / respuesta |
| --- | --- | --- |
| `POST /api/viajes/{id}/calificar` | Sanctum: pasajero o conductor participante | Enviar `puntuacion` (entero 1–5) y opcionalmente `comentario` (máximo 500 caracteres). Cada participante califica una vez; el viaje debe estar finalizado. |
| `POST /api/viajes/{id}/compartir` | Sanctum: pasajero propietario | Sin cuerpo. Devuelve `token` y `enlace` público para un viaje activo con conductor asignado. El frontend comparte ese enlace. |
| `GET /api/seguimiento/{token}` | Público, máximo 30 solicitudes por minuto | Devuelve origen, destino, estado, nombre del conductor, vehículo y ubicación actual. El token es una credencial de acceso: solo debe compartirse con personas autorizadas. Viajes finalizados o cancelados responden como no encontrados. |
| `POST /api/viajes/{id}/emergencia` | Sanctum: pasajero o conductor participante de un viaje activo; máximo 3 solicitudes por minuto | Sin cuerpo. Registra una notificación en la tabla `notifications` y la envía a administradores activos. No contacta policía ni servicios externos. |
| `GET /api/conductor/ganancias` | Sanctum y middleware `conductor` | Sin cuerpo. Devuelve ganancias del día, semana y total, además de historial paginado de viajes finalizados y cobrados. |
| `POST /api/login` | Público, límite existente de 5 por minuto | Enviar `password` y un solo identificador: `email` (correo o teléfono `+504########`, compatible con el cliente actual) o `telefono` con ese formato. La respuesta ante credenciales inválidas o cuentas no disponibles es genérica. |

El endpoint `GET /api/conductores` conserva el objeto superior `conductores`, pero cada elemento contiene únicamente `distancia_km`. `POST /api/viajes` sigue tomando la decisión del conductor mediante asignación automática; `conductor_id` no forma parte de los datos validados.

## Decisiones de seguridad y operación

- **CORS:** `config/cors.php` solo permite los orígenes indicados en `CORS_ALLOWED_ORIGINS` (separados por comas); por defecto no habilita orígenes cruzados. Configurar, por ejemplo, `CORS_ALLOWED_ORIGINS=https://app.ejemplo.com` en el entorno de despliegue y reconstruir la caché de configuración cuando corresponda. No se habilitan credenciales CORS.
- **HTTPS:** terminar TLS en el proxy o balanceador de producción y configurar `APP_URL` con `https://...`. El entorno local conserva HTTP. El enlace compartido usa `APP_URL`, no el host arbitrario de la petición.
- **Tokens Sanctum:** `SANCTUM_EXPIRATION` permite definir una expiración en minutos. Se conserva `null` como valor predeterminado para no invalidar de forma inesperada las sesiones existentes; significa que los tokens personales no expiran por tiempo y deben revocarse al cerrar sesión o ante incidentes. Acordar un plazo antes de imponer expiración en producción.
- **Consultas y rendimiento:** la búsqueda de conductores ya no carga nombres ni vehículos y devuelve solo distancias. El historial de ganancias usa una sola consulta paginada y filtra viajes por pago aprobado o reembolsado, sin cargar pagos individualmente. No se hicieron pruebas de carga sin una base local. La asignación automática calcula distancia sobre conductores elegibles y la ubicación se persiste en cada actualización; validar índices y frecuencia con datos reales antes de escalar.
- **Fechas de ganancias:** la aplicación está configurada en UTC y las columnas de viaje son `dateTime` sin zona horaria. Los límites de día/semana se calculan en `America/Tegucigalpa` (semana desde lunes), se convierten a UTC para consultar y las fechas del historial se entregan en la zona de Honduras.
- **Sin servicios externos:** el OTP continúa siendo simulado. Las alertas de emergencia solo generan notificaciones locales para administradores.

## Dependencias de esquema y alcance

- La migración existente de viajes todavía limita `cancelado_por` a `pasajero`, `sistema` y `administrador`, mientras que el controlador de cancelación del conductor guarda `conductor`. La migración de Wilfredo debe ampliar `chk_viajes_cancelado_por`; no se modificó ninguna migración.
- La tabla `notifications` aún depende de la migración de Wilfredo. Mientras no exista, la API de emergencia responde `503` indicando que la función no está disponible y no afirma que la alerta fue registrada.
- Los cupones quedan fuera de alcance porque la tabla de promociones fue eliminada del diseño. Requieren aprobación del profesor antes de reintroducirse.
- La verificación de identidad reutiliza los documentos del registro de conductores y la aprobación administrativa existentes.

## Estado de los pendientes

| N.º | Estado | Nota |
| --- | --- | --- |
| 1 | Existente | Aceptación y rechazo se mantienen en el controlador de solicitudes. |
| 2 | Existente | Avance y finalización se mantienen en el controlador de viajes. |
| 3 | Existente | El cálculo continúa usando la tarifa configurada. |
| 4 | Existente | Disponibilidad y ubicación siguen protegidas por middleware de conductor. |
| 5 | Existente | Registro de conductor y documentos privados se conservan. |
| 6 | Existente | Se conserva el servicio de asignación automática. |
| 7 | Parcial, pendiente de Wilfredo | El controlador ya permite cancelar al conductor; la restricción de base de datos debe aceptar `conductor`. |
| 8 | Parcial, pendiente de Wilfredo | El envío usa notificaciones de Laravel, pero la tabla aún no está disponible. |
| 9 | Existente | Se conserva el historial y seguimiento autenticado del pasajero. |
| 10 | Implementado | Calificación mutua con validación de participante, estado finalizado, bloqueo y restricción única existente. |
| 11 | Parcial, pendiente de Wilfredo | Enlaces, seguimiento público y endpoint de emergencia implementados; el registro de alertas requiere `notifications`. |
| 12 | Implementado | Ganancias y viajes cobrados, en zona horaria de Honduras. |
| 13 | Implementado | Login por correo o teléfono; OTP sigue simulado. |
| 14 | Parcial | Se quitó el recurso vacío de usuarios, se limitaron CORS y endpoints sensibles y se documentaron HTTPS, expiración y riesgos de rendimiento. |
| 15 | Implementado | La lista de conductores entrega solo distancias; el conductor de un viaje se asigna automáticamente. |

## Validación pendiente

La sintaxis PHP y el registro de rutas se verifican con `php -l` y `php artisan route:list --path=api` sin ejecutar migraciones. Los flujos que requieren datos reales —calificaciones, seguimiento, notificaciones, permisos, pagos y ganancias— deben probarse después con MySQL y Postman. No se afirma que esos flujos hayan sido probados contra base de datos.
