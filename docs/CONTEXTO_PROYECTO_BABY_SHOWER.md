# Contexto de desarrollo | WebApp Baby Shower

**Versión:** 1.0 · 22 de diciembre de 2026  
**Propietario de la idea:** Víctor Cofré Farías  
**Estado:** requerimientos base para diseñar y desarrollar el producto. Nombre comercial y marca por definir.

> Este documento es la fuente de contexto funcional y técnico para el equipo de desarrollo y los agentes de IA que trabajen en el proyecto. Sus decisiones actualizan el análisis anterior: el producto debe ser una webapp con Laravel 11, PHP 8.3, Vue y MongoDB, no una aplicación híbrida.

## 1. Objetivo del proyecto

Crear una plataforma web que ayude a futuros padres y organizadores a planificar un baby shower de manera sencilla, reducir la recepción de regalos repetidos o poco útiles, gestionar invitaciones y confirmar asistencia.

El organizador crea una lista personalizada de regalos que realmente necesita. Los invitados pueden reservar uno o más artículos de esa lista y una cantidad concreta de cada uno sin revelar a los demás qué regalo seleccionaron. La plataforma no vende ni despacha los productos: las personas los compran donde prefieran.

Cada evento tendrá una página privada, accesible únicamente por usuarios autenticados cuya invitación haya sido validada. El servicio se utilizará desde cualquier navegador, en especial desde teléfonos móviles, sin instalaciones obligatorias.

### 1.1. Modelo de negocio

- El uso base será gratuito.
- Se considerará publicidad discreta, no invasiva y coherente con la experiencia, sin vender datos de los participantes ni segmentar anuncios mediante datos de embarazo, menores o eventos privados.
- La plataforma contará con una sección de aportes voluntarios. El aporte que habilita la eliminación de anuncios será tratado como un beneficio digital; su operación tributaria/comercial debe validarse antes de habilitar pagos.
- Regla inicial propuesta: el aporte elimina los anuncios de un evento completo (organizador e invitados) durante toda su vigencia. No se obliga a los invitados a pagar ni se condiciona la confirmación o reserva.
- No implementar un marketplace, comisiones por venta de regalos, almacenamiento de tarjetas ni compras dentro de la plataforma en el MVP.

## 2. Stack tecnológico obligatorio

| Componente | Tecnología / decisión |
| --- | --- |
| Backend | Laravel 11.x, arquitectura MVC, PHP 8.3.x con los últimos parches compatibles |
| Frontend | Vue.js 3, Composition API y componentes Single File Component; Inertia.js con adaptador Laravel/Vue compatible, Vite |
| Diseño | Tailwind CSS compatible con el proyecto; componentes reutilizables, tokens de diseño y enfoque mobile-first |
| Base de datos | MongoDB; integración oficial `mongodb/laravel-mongodb`, extensión PHP `mongodb` y Composer |
| Acceso | Sesiones web de Laravel, cookies seguras, CSRF, middleware y Policies. No es necesaria una API REST pública ni JWT para el monolito |
| Correo | Laravel Mail (Mailable y plantillas Blade HTML + texto plano), proveedor transaccional SMTP/API configurable |
| Procesos asíncronos | Jobs/colas, Scheduler de Laravel y mecanismo de exclusión mutua; outbox durable en MongoDB |
| Archivos | Almacenamiento privado de imágenes mediante Laravel Storage, en disco aislado u objeto compatible; acceso autorizado |
| Pruebas | PHPUnit o Pest compatible con Laravel 11; pruebas de integración sobre MongoDB real de prueba y pruebas E2E responsive |
| Entrega | Git, documentación README, archivo `.env.example`, Composer/NPM lockfiles, índices y seeders sintéticos |

**Restricciones técnicas:**

- El frontend Vue y el backend Laravel pertenecen a un único proyecto, con rutas gestionadas desde Laravel (Inertia permite navegación moderna sin mantener una API/frontend separado). No crear una app móvil híbrida, Ionic ni Capacitor.
- MongoDB es la fuente de datos del dominio. No agregar MySQL como dependencia silenciosa. Validar compatibilidad de las versiones de Laravel MongoDB, PHP, MongoDB Server e Inertia antes de fijarlas en los lockfiles.
- Usar MongoDB Atlas o un replica set compatible para transacciones multidocumento, también en pruebas de concurrencia. Un servidor standalone no soporta las transacciones requeridas.
- MongoDB no se conecta desde el navegador. Solo el backend posee la cadena de conexión y aplica autorización y validación.
- Para colas, caché y sesiones, usar un driver compatible y probado (p. ej., Redis cuando se necesite, o una solución MongoDB verificada). No asumir que todas las funciones Laravel del driver SQL de base de datos están disponibles en MongoDB. En desarrollo local se podrán usar drivers de archivos/sync donde sirva; en producción el correo y la purga requieren ejecución durable y recuperación.
- **Advertencia de lanzamiento:** Laravel 11 dejó de recibir correcciones oficiales de seguridad el 12/03/2026. Se conserva Laravel 11 y PHP 8.3 porque es el stack solicitado. Antes de exponer datos reales a Internet, revisar dependencias y vulnerabilidades, y planificar actualización a una rama con soporte vigente. No cambiar el stack por iniciativa propia ni ignorar este riesgo.

## 3. Arquitectura y organización del código

```text
app/
  Models/                     # Modelos de MongoDB / relaciones del dominio
  Http/
    Controllers/              # Controladores delgados, separados por responsabilidad
    Requests/                 # Validación de entradas
    Middleware/               # Sesión, perfil y membresía activa
    Resources/                # Proyecciones explícitas de datos cuando aplique
  Policies/                   # Permisos por recurso y evento
  Services/
    InvitationService
    EventService
    GiftReservationService
    EventLifecycleService
  Jobs/                       # Recordatorios, cierre, notificación y purga
  Mail/                       # Mailables, incluidas versiones de agradecimiento
  Console/Commands/           # Comandos de mantenimiento
resources/
  js/
    Layouts/                  # Público, Organizador, Invitado, Administración
    Pages/                    # Páginas Inertia Vue
    Components/               # GiftCard, QuantitySelector, RSVP, Modal, etc.
    composables/
  views/
    app.blade.php             # Shell de Inertia
    emails/                   # Plantillas transaccionales compartidas
routes/
  web.php                     # Rutas web protegidas
  console.php                 # Scheduler
database/
  migrations/                 # Creación de colecciones, validaciones e índices según driver
  seeders/                    # Datos ficticios para desarrollo
tests/
  Feature/
  Unit/
```

Separar presentación, reglas de negocio y persistencia. No implementar reglas de inventario, fecha de eliminación ni permisos exclusivamente en Vue. Utilizar transacciones, servicios, validaciones y pruebas automatizadas. Las rutas y controladores no deben exponer documentos completos de MongoDB ni relaciones reservante-regalo.

## 4. Perfiles y permisos

| Acción | Administrador general | Organizador del evento | Invitado verificado |
| --- | --- | --- | --- |
| Crear evento | Gestión excepcional autorizada | Sí | Solo si crea su propio evento como organizador |
| Gestionar invitados y recordatorios | Soporte autorizado y auditado | Sí, en sus eventos | No |
| Ver detalles privados del evento | Solo por soporte justificado | Sí, en sus eventos | Sí, en eventos de su membresía |
| Administrar lista y cantidades solicitadas | Excepcional | Sí | No |
| Confirmar asistencia | No como administrador | Consulta y conteos | Sí, para sí |
| Reservar y liberar regalos | No como administrador | No por defecto en su evento | Solo sus propias reservas |
| Ver disponibilidad agregada | Según alcance de soporte | Sí | Sí |
| Conocer quién reservó un regalo | Solo acceso excepcional y auditado, cuando sea imprescindible | No | Solo su propia selección |
| Gestionar usuarios, abuso y configuración global | Sí | No | No |

El administrador es un rol global; organizador e invitado son relaciones por evento. Una misma cuenta puede organizar un evento y ser invitada a otro. No otorgar acceso global por obtener una membresía local. El administrador general debe usar MFA y los accesos de soporte a datos sensibles deben quedar registrados.

## 5. Requerimientos funcionales

### RF-01. Registro, sesión y verificación

- Registro web del organizador (nombre, correo electrónico y contraseña segura o acceso sin contraseña verificado).
- El invitado registra los datos básicos necesarios: nombre y correo, con otros datos opcionales solo si se justifican. No solicitar RUT, fecha de nacimiento ni datos de salud.
- Usar verificación del correo y controles antisuplantación. Para invitaciones: token opaco aleatorio y código de un solo uso enviado al contacto previamente autorizado, con vencimiento, revocación, límite de intentos y reenvíos.
- El enlace recibido por WhatsApp u otro canal puede dirigir a la pantalla de acceso, pero nunca concede acceso por sí solo. El código se envía al contacto invitado, no a uno nuevo elegido por quien abrió el enlace.
- La verificación confirma control del canal, no identidad legal. No revelar si un correo está registrado al responder errores.
- Recuperación de cuenta, cierre de sesión, caducidad de sesiones y revocación de accesos.

### RF-02. Eventos

- Crear, editar, publicar, cancelar y administrar eventos propios.
- Campos: nombre/título, descripción, fecha y hora publicada, zona horaria, modalidad o ubicación, instrucciones, imagen de portada opcional, cupo y configuración de recordatorios.
- Guardar fecha como instante UTC y zona horaria IANA; por defecto `America/Santiago`. Mostrar fechas localizadas en español de Chile.
- Crear una URL única y opaca para la página privada. Una visita sin autorización solo muestra un portal genérico de acceso; no revela nombres, ubicación, fecha privada ni imágenes en título, metadatos o vista previa.
- Permitir actualización de fecha antes de la celebración, con aviso a invitados y recálculo de recordatorios y fecha de eliminación.
- Estados: `draft`, `published`, `grace_period`, `closing`, `deleted`; `cancelled` cuando corresponda. No acceder a contenido de un evento eliminado. Un evento eliminado no podrá recuperarse desde la interfaz.

### RF-03. Invitaciones y confirmación de asistencia (RSVP)

- Crear invitaciones individuales por correo y generar un enlace para compartir. Evitar duplicados por evento y contacto normalizado.
- Permitir reenvío controlado, revocación y actualización de invitaciones; en caso de cambiar contacto, emitir una nueva verificación.
- Estados de invitación: pendiente, aceptada/verificada, revocada o vencida.
- Estados RSVP independientes de la lista de regalos: pendiente, confirmada o rechazada.
- Registrar número de acompañantes solo si el organizador lo permite, sin exceder cupos. No exigir compra ni reserva para confirmar asistencia.
- Panel de organización: total invitados, confirmados, rechazados, pendientes y personas esperadas (confirmados + acompañantes).
- Recordatorios configurables por evento, específicos para invitados activos, sin envío repetido. Avisar cambios relevantes. No mandar recordatorios tras la celebración, cancelación o eliminación.

### RF-04. Listado y fichas de regalos

El organizador puede crear, editar, ordenar, priorizar y desactivar regalos de su evento. Cada regalo será una ficha individual, no una fila de una lista de compras sin contexto.

| Campo | Regla |
| --- | --- |
| Nombre del regalo | Obligatorio; claro para el invitado |
| Descripción / instrucciones | Opcional; detalles relevantes |
| Categoría | Pañales, vestuario, higiene, alimentación, descanso, juguetes, otros; catálogo extensible |
| Marca | Opcional, relevante cuando se necesita una específica |
| Modelo / talla / variedad / color | Opcionales; distinguir variantes y evitar compras erróneas |
| Cantidad solicitada (`requested_qty`) | Entero positivo, valor inicial 1 |
| Unidad de medida | Ej. unidad, paquete, juego. Mostrarla de forma consistente |
| Cantidad comprometida (`reserved_qty`) | Calculada y mantenida por el backend |
| Cantidad disponible | `requested_qty - reserved_qty`, nunca negativa |
| URL de referencia | Opcional, HTTP/HTTPS válida; enlace informativo al producto o comercio |
| Imagen | Opcional; carga controlada, imagen de referencia o placeholder de categoría |
| Precio referencial | Opcional, CLP, no vinculante |
| Prioridad | Opcional: normal, importante, imprescindible (definir etiquetas finales) |
| Notas | Opcional: alternativas aceptables, características y preferencias |

La ficha debe mostrar imagen, nombre, especificaciones, cantidad solicitada/disponible y la acción principal de reservar. No permitir que un usuario modifique la cantidad solicitada si no es el organizador. No mostrar el nombre, correo, avatar ni otro identificador de quien reservó. Validar tipos y tamaños de archivo, recodificar imágenes, quitar metadatos EXIF y optimizar miniaturas; validar enlaces sin descargar arbitrariamente URLs internas. No incrustar trackers o imágenes remotas que revelen la visita de un invitado.

### RF-05. Reserva por cantidad y prevención de duplicados

**Regla principal:** no permitir regalos duplicados, excepto cuando el organizador haya solicitado más de una unidad del mismo regalo. La repetición autorizada es de unidades de una única ficha, no de regalos idénticos independientes.

- Cuando `requested_qty = 1`, solo un invitado puede reservar la unidad. Una segunda reserva se rechaza indicando que ya no está disponible.
- Cuando `requested_qty > 1`, un invitado puede reservar una, varias o todas las unidades disponibles. Otros invitados pueden reservar únicamente las restantes.
- La cantidad a reservar debe ser un entero entre 1 y el saldo disponible en el momento de confirmar. El backend revalida al confirmar; la validación de la interfaz no es suficiente.
- Las reservas de diferentes regalos están permitidas, aunque un invitado no esté obligado a reservar ninguno.
- Un invitado puede ver, aumentar, reducir o liberar su propia reserva antes de la fecha del evento; cada cambio aplica solo la diferencia de unidades.
- Una unidad reservada y recibida sigue consumiendo unidades: marcarla como recibida no libera stock. El organizador marca cantidad recibida agregada sin vincularla al invitado; el estado de recepción será independiente de la identidad.
- Desactivar una ficha no puede eliminar compromisos existentes sin una acción explícita y notificación adecuada. No reducir `requested_qty` por debajo de lo reservado. Mostrar aviso ante fichas aparentemente duplicadas por nombre/variante normalizados, para que el organizador consolide las unidades en vez de crear un segundo registro. No fusionar variantes diferentes automáticamente.
- Estados visuales: disponible, parcialmente reservado, totalmente reservado. Agotados se conservan visibles con una etiqueta amigable y botón deshabilitado; no revelar reservantes.

#### Ejemplo obligatorio (caso de pañales)

| Operación | Solicitados | Reservados | Disponibles | Resultado |
| --- | ---: | ---: | ---: | --- |
| Organizador publica 10 paquetes marca X, talla S | 10 | 0 | 10 | Disponible |
| Invitado A reserva 5 paquetes | 10 | 5 | 5 | Parcialmente reservado |
| Invitado B intenta reservar 6 paquetes | 10 | 5 | 5 | Rechazar, mostrar saldo 5 |
| Invitado B reserva 3 paquetes | 10 | 8 | 2 | Parcialmente reservado |
| Invitado C reserva 2 paquetes | 10 | 10 | 0 | Totalmente reservado |
| Invitado A reduce su reserva de 5 a 3 | 10 | 8 | 2 | Se liberan 2 unidades |

El invitado A ve sus 3 paquetes reservados tras el último cambio. El organizador y los demás invitados ven únicamente la disponibilidad global, no quién reservó cada cantidad.

### RF-06. Privacidad del regalo

- El organizador puede conocer qué artículos están cubiertos y cuáles faltan, pero no el vínculo con el invitado.
- Solo el invitado autenticado puede ver sus propias reservas, usando el identificador de su membresía validado por el servidor.
- No cargar reservantes en props de Inertia, JSON, HTML, listados de red, exportaciones, URLs, correos o historial visible.
- No mostrar actividad en tiempo real nominativa, horas exactas de reservas de otros usuarios ni mensajes que permitan inferir fácilmente quién seleccionó.
- Los datos existe en la capa privada para mantener integridad y permitir liberar unidades. No prometer anonimato absoluto frente al operador técnico o deducciones en grupos pequeños.

### RF-07. Panel de organización y experiencia del invitado

**Organizador:** resumen de evento, fecha y lugar, enlace privado, tarjetas de asistencia, cantidad de regalos solicitados y comprometidos, pendientes, edición de ficha, listado de invitados y recordatorios. Separar listado de invitados del estado agregado de regalos.

**Invitado:** página de evento responsive, instrucciones y RSVP visible sin navegar demasiado; cuadrícula de regalos filtrable por categoría/disponibilidad, detalle y selector de cantidad, confirmación de selección, sección privada "Mis regalos". Mostrar información de saldo actualizada y resolver conflictos de disponibilidad con mensajes claros.

**Administrador general:** indicadores agregados de cuentas y eventos, gestión de configuraciones, moderación, soporte auditado, fallos de cola/correo y ciclo de eliminación. No mostrar relaciones regalo-invitado por defecto.

### RF-08. Ciclo de vida: eliminación automática a los 10 días corridos

**Requerimiento obligatorio:** transcurridos 10 días corridos desde la fecha publicada del evento, eliminarlo automáticamente y enviar el agradecimiento correspondiente el día en que se realiza la eliminación.

- Definición de implementación inicial: `delete_at = fecha/hora_evento + 10 días calendario` en la zona horaria del evento. No son días hábiles ni un plazo móvil contado desde el último acceso. El cálculo usa fecha local y luego se guarda en UTC. Ejemplo: evento el 05/01/2027 a las 17:00 en Santiago, vencimiento el 15/01/2027 a las 17:00 en Santiago.
- Si se decide ofrecer eventos de día completo sin hora, contar desde el cierre de esa fecha local y aplicar los 10 días calendario. El formulario MVP solicita fecha y hora.
- Tras pasar la fecha de celebración, entra en `grace_period`: la página permanece privada y consultable. Propuesta base: no aceptar nuevas reservas ni cambios de RSVP desde ese momento; permitir al organizador registrar recepción y revisar información hasta la eliminación. Validar este comportamiento en producto.
- Mostrar al organizador la fecha exacta de eliminación desde que publica el evento, y a participantes en un aviso de cierre sin fricción. Si el organizador cambia la fecha antes del inicio, recalcular `delete_at`. No permitir cambiar la fecha de un evento ya celebrado para eludir la retención.
- El Scheduler ejecuta periódicamente un comando de búsqueda de eventos vencidos, por ejemplo cada minuto. Usar `delete_at <= ahora`, índice y bloqueo/claim atómico con lease/reintento. Debe funcionar tras una caída temporal del scheduler.
- A la hora de expiración, el evento queda inaccesible para usuarios incluso si el proceso de limpieza aún no termina. Middleware/Policies verifican `delete_at` y estado en cada solicitud y mutación.
- No depender de un TTL de MongoDB para borrar directamente eventos: podría eliminar antes de crear las notificaciones y no coordina sus colecciones relacionadas. Usar TTL solo para registros temporales auxiliares que no requieran procesos adicionales.
- En la misma transición lógica de cierre preparar, de forma segura y durable, las notificaciones finales; eliminar los datos propios del evento y documentos dependientes (invitaciones, membresías, RSVP, regalos, reservas, avisos pendientes, imágenes privadas y otros ficheros vinculados).
- No eliminar cuentas globales de usuarios, perfiles de otros eventos ni registros contables con obligación legal de conservarlos. No conservar una copia indefinida del evento por comodidad.
- La cancelación anticipada es un flujo separado: revocar acceso y detener recordatorios inmediatamente. Definir su política de borrado de forma explícita, nunca enviar un correo que dé a entender que un evento cancelado se celebró.
- Los respaldos deben tener plazo documentado y eliminación/rotación. Una restauración no puede reactivar eventos expirados o reenviar agradecimientos. Si existen exigencias de conservación legal, conservar exclusivamente lo estrictamente necesario y separado.

### RF-09. Correo de agradecimiento en el día de eliminación

Al finalizar el periodo de 10 días y ejecutar el cierre del evento, generar y enviar:

1. Un correo individual al organizador.
2. Un correo individual a cada invitado con membresía verificada, RSVP confirmado y participación en el proceso (al menos haber accedido o confirmado por sí mismo). No exigir que haya reservado un regalo, no asumir asistencia física. Excluir pendientes, rechazados, revocados y contactos no verificados.

No usar listas de destinatarios visibles ni incluir información de otros participantes. Deduplicar al organizador si también figura en una invitación. No incluir detalle de reservas, identidad de quien reservó, dirección, datos del bebé ni acceso al evento eliminado.

**Requisitos de implementación:**

- Preparar un outbox transaccional en MongoDB con la lista mínima de destinatarios válidos, plantilla por rol, datos mínimos del mensaje, clave de idempotencia estable por evento/destinatario/tipo y estado de entrega.
- El proceso de cierre reclama el evento y congela cambios, crea los registros de envío con índices únicos en estado pendiente de purga y confirma la transición. Luego borra el evento y su contenido. Al verificar la purga, habilita el envío de los agradecimientos ese mismo día mediante la cola. El correo no depende de volver a consultar datos borrados; un cierre recuperable registra la transición para activar envíos incluso si un worker se interrumpe.
- El proceso de purga debe ser recuperable e idempotente, incluyendo imágenes externas: marcar pasos y reintentar si fallan. No mantener datos completos del evento esperando un correo fallido.
- Si el proveedor de correo falla, reintentar con backoff, registrar estado y notificar al panel de administración. No reenviar a destinatarios confirmados como aceptados por el proveedor. Usar la clave de idempotencia del proveedor si está disponible; sin ella, manejar resultado incierto antes de reintentar. No garantizar exactamente una entrega ante un fallo externo ambiguo.
- Conservar temporalmente los datos mínimos del outbox cifrados, solamente para reintentos y diagnóstico; propuesta: máximo 72 horas tras el cierre, luego suprimirlos. Retener solo métricas agregadas y trazabilidad técnica no identificable según política. No retrasar indefinidamente la eliminación por un problema de correo.
- Template HTML con versión de texto plano, español de Chile, visible en Gmail, Outlook y móvil. No enviar estos mensajes como publicidad, newsletter o suscripción automática.
- El enlace, si existe, se limita a la página principal del servicio y a la política de privacidad/soporte. No dirigir al evento purgado.

#### Diseño y texto de referencia de los correos (no textos comerciales definitivos)

**Organizador**

- Asunto: ¡Gracias por confiar en nosotros para tu baby shower!
- Encabezado: «Cada detalle cuenta».
- Cuerpo: «Hola, [nombre]. Gracias por permitirnos acompañarte en la organización de este momento tan especial. Esperamos que la celebración haya estado llena de cariño y que nuestra plataforma te haya ayudado a coordinar los regalos y las personas que querías tener cerca. El plazo de disponibilidad de tu evento ha finalizado. Hemos cerrado tu página y eliminado los datos de ese evento según nuestra política de privacidad. ¡Te deseamos lo mejor en esta nueva etapa!»
- Pie: identidad visual, despedida cálida y enlace opcional a la web principal.

**Invitado confirmado**

- Asunto: ¡Gracias por ser parte de este momento especial!
- Encabezado: «Gracias por acompañarnos».
- Cuerpo: «Hola, [nombre]. Gracias por participar en la organización de este baby shower y por ser parte de esta experiencia. Fue un gusto acompañarte en la coordinación de la celebración. La página del evento ha finalizado su periodo de disponibilidad. ¡Gracias por confiar en nosotros!»
- Pie: identidad visual y enlace opcional a la web principal.

Emitir el mensaje de cierre/eliminación una vez que se confirme la purga de datos del evento, mediante el outbox durable preparado previamente. Si la eliminación se encuentra en curso, no afirmar que los datos ya se borraron. La notificación se intenta el día efectivo de cierre y purga; si un fallo de infraestructura impide completar el proceso, reanudar automáticamente y mantener supervisión.

## 6. Modelo de datos base (MongoDB)

Nombres técnicos en inglés, interfaces en español. Los campos se pueden extender mediante una decisión documentada.

| Colección | Campos relevantes e índices |
| --- | --- |
| `users` | `_id`, name, normalized_email (único), password_hash si aplica, email_verified_at, global_role, status, timestamps |
| `events` | `_id`, owner_id, public_slug (único opaco), title, description, starts_at, timezone, delete_at, location, cover_key, capacity, status, closure_version, ads_disabled, timestamps. Índices owner_id/status y status/delete_at |
| `invitations` | event_id, normalized_contact, channel, token_hash/code_hmac, expires_at, attempts, status; único event_id + contacto; índices por evento y expiración |
| `memberships` | event_id, user_id, role, verified_at, rsvp_status, guest_count, participated_at, revoked_at. Único event_id + user_id |
| `gifts` | event_id, title, category, specifications, brand, variant, unit, requested_qty, reserved_qty, received_qty, reference_url, image_key, reference_price_clp, priority, active, timestamps; índice por event_id |
| `reservations` | event_id, gift_id, membership_id, quantity, status (active/released), version, timestamps; único gift_id + membership_id, índices event_id/gift_id y event_id/membership_id |
| `notification_outbox` | event_ref opaco, recipient mínimo cifrado, template_key, payload mínimo, channel, send_at, attempts, status, dedup_key (único), provider_message_id, purge_at |
| `event_closures` | referencia pseudónima no reutilizable, fecha y fase de cierre, contadores, clave de idempotencia, lease de ejecución, marcas de progreso; minimizar y aplicar retención |
| `audit_logs` | acceso excepcional, actor autorizado, acción, fecha, motivo, correlación técnica sin datos sensibles innecesarios; retención acotada |
| `payments` | futuro: referencia externa de operación, estado confirmado, beneficio ads_disabled asociado al evento, timestamp, importe; sin tarjetas, retención legal independiente |

La aplicación define validaciones de tipo y esquema e índices; usar las capacidades de validación de documentos de MongoDB cuando sea apropiado. Evitar almacenar imágenes en base64 dentro de documentos y listas grandes de reservas en documentos de evento. Separar colecciones privadas de proyecciones públicas para miembros.

### 6.1. Invariantes y concurrencia

```text
requested_qty es entero >= 1
0 <= reserved_qty <= requested_qty
available_qty = requested_qty - reserved_qty
reserved_qty = suma de cantidades de reservas activas
0 <= received_qty <= reserved_qty
```

- Garantizar igualdad entre el contador y las reservas activas en una transacción MongoDB.
- En el servicio de reservas: validar actor, evento activo no expirado, ficha activa, versión e idempotency key. Emplear una actualización atómica condicional del documento `gifts` que compruebe saldo suficiente para incrementar `reserved_qty`, junto a la escritura de la reserva; si alguna operación falla, abortar todo.
- Utilizar índices únicos, control de versión o condiciones de actualización para detectar cambios concurrentes. Cuando exista conflict/retry, recalcular disponibilidad y no confirmar una reserva con saldo obsoleto. En errores de commit ambiguo consultar el resultado mediante idempotencia.
- No usar `lockForUpdate` de SQL como sustituto de estas operaciones en MongoDB. No confiar en el estado Vue ni en un cálculo cliente.
- Cuando el usuario reduce o cancela, actualizar solo el delta y devolver unidades, sin permitir negativos. Si recibido agregado excediera el nuevo reservado, impedir el cambio y requerir conciliación del organizador.
- Serializar todas las modificaciones de un evento con su transición de cierre mediante control de versión/claim en la transacción (la mutación no puede confirmar después del cierre). Las actualizaciones de fecha, revocación, cierre y reserva deben respetar esta misma condición.
- Una rutina de integridad interna puede comprobar divergencias y alertar; no corregir contadores o eliminar reservas automáticamente sin entender la causa.

## 7. Reglas de diseño UI/UX

### 7.1. Personalidad visual

La webapp debe proyectar confianza, calidez, cercanía, orden y celebración; no parecer una planilla, un panel administrativo genérico o una tienda de juguetes saturada. El producto organiza una experiencia familiar, no presiona una compra.

- Identidad neutral e inclusiva: evitar depender de azul/rosa y de estereotipos de género.
- Paleta inicial propuesta: crema cálido `#FFF9F4`, fondos blancos `#FFFFFF`, verde salvia `#D5E5DE`, coral suave `#F6D6CB`, acento durazno `#EF997C`, texto grafito oscuro `#213A37`, primario oscuro `#25665C`. No usar colores suaves como texto de bajo contraste; verificar contraste de cada combinación.
- Tipografía sans moderna y legible (por ejemplo Inter o Nunito Sans), con pesos variados y tamaños consistentes. Interlineado amplio y jerarquía clara.
- Superficies suaves, tarjetas con esquinas 14–20 px, sombras discretas, íconos de línea y elementos ilustrativos originales o con licencia. No abusar de gradientes, efectos ni animaciones.
- Define tokens de color, tipografía, espaciados (escala de 4/8 px), radios, estados, sombras y estilos de botones; reutilizar componentes Vue en lugar de duplicar plantillas.

### 7.2. Responsive y accesibilidad

- Mobile-first; verificar anchos 320, 375, 390, 768, 1024 y 1440 px, Safari/iOS y Chrome/Android más escritorio. Nunca depender de hover.
- Cuadrícula de regalos: 1 columna en teléfono pequeño, 2 cuando el ancho lo permita, 3–4 en escritorio; conservar proporción y legibilidad. La ficha ampliada puede ser modal accesible o página.
- Botones táctiles de al menos 44 × 44 px, foco visible, navegación con teclado, aria-label cuando aplique, texto alternativo de imágenes. Cumplir WCAG 2.2 AA como objetivo de validación, incluyendo contraste y reducción de movimiento.
- Selector de cantidad con botones menos/más, campo numérico accesible, saldo visible, min/max dinámicos y confirmación explícita. No usar únicamente colores para indicar agotado; incluir texto.
- Acciones principales claras: «Crear mi evento», «Confirmar asistencia», «Reservar regalo», «Actualizar reserva», «Liberar reserva». Mostrar estados de carga, error, éxito y vacío; resolver conflictos de stock actualizando el saldo sin borrar toda la experiencia.
- Una pantalla de evento acogedora con cabecera visual, datos básicos y RSVP; la fricción de registro/verificación debe ser mínima sin rebajar seguridad.
- Paneles administrativos más sobrios, con tarjetas métricas, navegación simple y tablas que se adaptan a listas en pantallas pequeñas.
- Acceso a regalos de referencia mediante enlace externo seguro; explicar que la web no vende productos.
- Si se habilita publicidad, usar un espacio discreto, no interrumpir OTP, reserva, RSVP ni formularios; no cubrir contenido. Tras el aporte confirmado, la publicidad desaparece del evento conforme a la regla del negocio.

### 7.3. Diseño de correos

- Composición responsive con ancho máximo aproximado de 600 px, logo/identidad, encabezado suave, ilustración ligera genérica (sin fotos de menores), contenido de lectura fácil, tarjeta principal y pie discreto.
- Plantilla base compartida para invitación, verificación, cambio de evento, recordatorios y agradecimiento; personalizar tono y contenido por destinatario. Los correos de cierre tienen estética más emotiva que los administrativos.
- Usar HTML compatible con clientes de correo, CSS inline y tablas de presentación si son necesarias; evitar JavaScript, dependencias de Vue en el correo y recursos privados o esenciales remotos. Texto plano alternativo y enlaces HTTPS.
- Validar en móvil, escritorio y modo oscuro. No incrustar rastreadores ni incluir listas de invitados o regalos de terceros.

## 8. Requerimientos no funcionales

| Código | Requerimiento |
| --- | --- |
| RNF-01 Seguridad | HTTPS, cookies Secure/HttpOnly/SameSite según flujo, CSRF, rate limiting, Form Requests, Policies, escape de salida, validación de archivos, consultas sin operadores arbitrarios aportados por cliente, secretos fuera del repositorio, principio de mínimo privilegio |
| RNF-02 Aislamiento | Toda búsqueda y mutación autorizada por evento y membresía; identificadores opacos no equivalen a autorización |
| RNF-03 Integridad | Reserva atómica, sin sobreventa, cancelaciones consistentes y pruebas concurrentes con réplica |
| RNF-04 Privacidad | Datos mínimos, privacidad por defecto, no incluir nombres de menores, salud ni fotos sensibles; aviso, solicitudes de acceso/corrección/supresión y transferencias/proveedores documentados |
| RNF-05 Rendimiento | Imágenes optimizadas (miniaturas y lazy loading), paginación razonable; objetivo inicial p95 de lectura < 1 s en servidor bajo carga del piloto, medir antes de prometer SLA |
| RNF-06 Disponibilidad | Registrar salud del servicio, colas y scheduler; reintentos controlados; backup cifrado y restauración ensayada con prevención de reactivar datos expirados |
| RNF-07 Mantenibilidad | Componentes Vue y servicios Laravel reutilizables; ambientes separados, logs redactados, código documentado y CI con pruebas y auditoría de dependencias |
| RNF-08 Accesibilidad | Diseño mobile-first, interacción por teclado/tacto, contraste y formularios accesibles |
| RNF-09 Cierre y borrado | Ventana de 10 días corridos, expiración de acceso inmediata, eliminación verificable y notificación final idempotente |
| RNF-10 Cumplimiento en Chile | Revisar marco vigente: Ley 19.628 y preparación para Ley 21.719, cuya vigencia general es 15/10/2027 por Ley 21.855; revisar avisos y pago con asesor competente antes de lanzamiento |

## 9. Casos de aceptación obligatorios

| ID | Caso | Resultado esperado |
| --- | --- | --- |
| CA-01 | Invitado abre enlace público sin validar correo | Solo pantalla de acceso, sin metadatos privados |
| CA-02 | Enlace reenviado / OTP de otro correo | Acceso denegado, sin revelar datos |
| CA-03 | Invitado cambia ID para visitar otro evento | Acceso denegado |
| CA-04 | Regalo solicitado 1; dos reservas simultáneas | Solo una se confirma, saldo cero |
| CA-05 | Pañales talla S, pedido 10, reserva 5 | Saldo 5 y ficha disponible |
| CA-06 | Reserva mayor al saldo | Error y saldo actualizado, ninguna escritura parcial |
| CA-07 | Solicitudes concurrentes de 5 y 6 sobre saldo 10 | A lo sumo 10 comprometidos; transacción inválida rechazada/reintentada |
| CA-08 | Cambio o liberación de reserva propia | Ajuste exacto de unidades; no duplicar reservas |
| CA-09 | Recibido/ajuste de cantidad solicitada incompatible | Rechazo o flujo explícito de conciliación |
| CA-10 | Organizador inspecciona props, JSON o exportaciones | No aparece identidad de reservantes ni detalles de reservas ajenas |
| CA-11 | RSVP confirmado sin regalo reservado | Confirmación válida |
| CA-12 | Fecha original cambia antes de la celebración | Se recalculan recordatorios y delete_at |
| CA-13 | Evento 05/01/2027 17:00 Chile | Acceso autorizado hasta antes del 15/01/2027 17:00 local; después inaccesible y proceso de purga |
| CA-14 | Cierre con cinco confirmados, dos pendientes y uno revocado | Un correo al organizador y uno a cada confirmado verificado participante; ningún otro |
| CA-15 | Scheduler se ejecuta dos veces o se reinicia | No duplica notificaciones ni purgas, reanuda pasos pendientes |
| CA-16 | Correo falla durante el cierre | Se registra/reintenta solo con outbox mínimo, sin restaurar datos de evento |
| CA-17 | Eliminación de un evento con usuario en otro evento | Permanecen cuenta y datos del otro evento; se suprimen datos e imágenes del eliminado |
| CA-18 | Aporte confirmado en futuro | Publicidad suprimida para el evento; retorno de checkout manipulado no cambia estado |
| CA-19 | Vista en celular y escritorio | No hay desplazamiento horizontal involuntario; RSVP, reserva y cierre legibles y accesibles |
| CA-20 | OTP caducado/reutilizado o demasiados intentos | Denegación y control de reintentos, sin registrar secretos |

## 10. Priorización de implementación

1. **Fundación:** repositorio Laravel 11/PHP 8.3 + Vue3/Inertia + MongoDB, configuración segura, layout y sistema de componentes. Verificar compatibilidad y plan de soporte antes de producción.
2. **Autenticación y eventos:** registro, perfiles, invitaciones verificadas, membresías y página privada; pruebas de aislamiento.
3. **Regalos y reservas:** fichas, carga de imágenes, cantidades, transacciones y pruebas de concurrencia. Validar privacidad también en payloads de Inertia.
4. **RSVP y recordatorios:** panel organizador, estados/cupos, cola y plantillas de correo.
5. **Ciclo de vida:** grace period, fecha de cierre, outbox, purga programada, plantillas de agradecimiento y pruebas de fallos/reintentos.
6. **QA responsive y piloto:** pruebas E2E, revisión accesibilidad, restauración e incidentes. Probar con pocos eventos autorizados.
7. **Monetización posterior:** aportes, validación de webhook, reglas sin anuncios y publicidad discreta, solo al validar el uso.

## 11. Instrucciones para agentes de desarrollo

- Leer este archivo antes de modificar el código; tratar los requerimientos y casos de aceptación como criterios de entrega. Mantener un registro de decisiones técnicas.
- No inventar funcionalidad fuera de alcance ni reemplazar stack acordado sin autorización. No agregar requerimientos contradictorios de versiones anteriores.
- Mantener completamente separadas las rutas, páginas y datos de administración, organización e invitado; revisar autorización en el backend, no solamente en la UI.
- Priorizar primero integridad, privacidad, cierre automático y flujo de reserva; después refinamiento visual.
- No usar datos reales en seeders ni enviar correos reales desde pruebas. Usar el transport de correo de testing/log o sandbox. Nunca exponer tokens, privadas, contraseñas ni configuraciones de producción.
- Cada incremento debe incluir pruebas y actualización de README con instalación, configuración, ejecución, scheduler, worker, índices MongoDB, migraciones/seeders y pruebas. No ejecutar borrado en producción o cambios de infraestructura sin autorización específica. Simular purgas en ambiente aislado, con datos ficticios.
- Si una regla requiere una decisión aún no validada, conservar la opción indicada como propuesta y documentar el supuesto (nombre y marca comercial, cancelación anticipada, beneficio de aporte, precio/aporte, canal SMS/WhatsApp futuro).

## 12. Referencias técnicas principales (consultadas el 22/12/2026)

- [Laravel 11 — notas de versión y política de soporte](https://laravel.com/docs/11.x/releases)
- [Laravel MongoDB — integración oficial y compatibilidad](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/)
- [Laravel MongoDB — transacciones y requisitos de replica set](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/interact-data/transactions/)
- [Laravel MongoDB — compatibilidad de funcionalidades en Laravel 11 (documentación 4.x)](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/v4.x/feature-compatibility/)
- [Inertia — adaptador oficial Laravel y configuración](https://inertiajs.com/server-side-setup)
- [Laravel 11 — programación de tareas](https://laravel.com/docs/11.x/scheduling)
- [Laravel 11 — correo](https://laravel.com/docs/11.x/mail)
- [BCN — Ley 19.628](https://www.bcn.cl/leychile/navegar?idNorma=141599)
- [BCN — Ley 21.719, texto con vigencia de octubre de 2027](https://www.bcn.cl/leychile/navegar?idNorma=1209272&idVersion=2027-10-15)
- [BCN — Ley 21.855](https://www.bcn.cl/leychile/navegar?idNorma=1230520)

---

**Resultado esperado:** una webapp familiar, moderna y segura en la que cada evento se gestione de forma privada, las unidades de regalos no se dupliquen por sobre lo solicitado y los datos del evento se eliminen automáticamente transcurridos diez días corridos, con una despedida cuidada para las personas que participaron.
