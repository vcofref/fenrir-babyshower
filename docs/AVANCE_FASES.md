# Entrega incremental F2–F8

## F2 — Eventos

Implementado: creación, edición previa a la celebración, publicación, cancelación, panel por propietario/membresía, fechas UTC con zona IANA y vencimiento a diez días calendario locales. Prueba básica aprobada (10 aserciones), Pint y build correctos.

Decisión de cancelación: revocar acceso inmediatamente y programar purga inmediata; no enviar agradecimiento de celebración. Las portadas privadas y avisos de cambio se integran con las fases de archivos/notificaciones siguientes. Por ello esta entrega todavía no acredita todos los criterios F2.

## F3 — Participación

Interfaz de invitaciones individuales, reenvío con rotación del enlace, revocación, conteos y RSVP con cupos transaccionales. Compilación y pruebas de acceso aprobadas. Pendientes: cambio de contacto, recordatorios configurables y avisos de reprogramación; se implementarán con el procesamiento durable de notificaciones. No se declara F3 completa todavía.

## F4 — Catálogo

Fichas administrables con variantes, precio, prioridad, orden, estado e imagen privada recodificada a JPEG sin EXIF. Imágenes limitadas a 5 MB/24 megapíxeles y servidas solo tras autorización. No se descargan URLs remotas. Bloqueados ajustes incompatibles con reservas. Build/Pint y prueba básica de alta/permiso aprobados. Pendiente: advertencias de duplicados y revisión visual integral.

## F5 — Reservas

Reservas por cantidad absoluta con comparación del valor anterior, transacción MongoDB y serialización por documento de evento. Se valida disponibilidad y recepción agregada; solo se proyecta la reserva propia, nunca identidades ajenas. Filtros y Mis regalos incorporados. Prueba básica de saldo/rechazo/liberación aprobada (8 aserciones), Pint/build correctos. No se han ejecutado pruebas de carga/concurrencia múltiple; no se declara verificado ese criterio todavía.

## F6 — Cierre

Transición a grace_period, cierre con snapshot mínimo cifrado de destinatarios, purga recuperable de colecciones/imágenes y outbox con clave única. Agradecimiento solo después de verificar purga; cuentas globales conservadas. Cancelación no genera agradecimiento. Datos de entrega se eliminan a las 72 h; cierre técnico a los 7 días (valores iniciales documentados, sujetos a política final). Prueba básica aprobada (7 aserciones). Ante una entrega SMTP ambigua se registra uncertain, sin reenvío automático que pueda duplicar el correo. Pendientes: revisión administrativa de ese estado y formato final HTML/texto; no se garantiza exactamente una entrega externa.
