# Entrega incremental F2–F8

## Estado consolidado

Los apartados siguientes conservan el historial por incremento. La integración F7 posterior resolvió portadas, avisos de cambio, recordatorios, cambio de contacto/reinvitación, avisos de duplicados, HTML/texto y revisión administrativa del correo incierto. F2–F6 cuentan con implementación funcional y pruebas básicas, incluyendo un recorrido integrado. No se declara una certificación de concurrencia/carga, WCAG ni interoperabilidad con todos los clientes de correo: por instrucción del usuario se realizó validación básica.

F7 incorpora panel de cuentas/eventos, moderación auditada, outbox incierto, último mantenimiento, exportación de datos propios, corrección de nombre y aviso informativo del piloto. Las políticas definitivas, prueba de restauración real y piloto externo requieren contexto de despliegue y operador; están documentados y no se presentan como realizados. F8 permanece bloqueada por proveedor, modalidad/monto y credenciales sandbox no definidos.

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

## F7 — Integración

Validación consolidada: 39 pruebas aprobadas y 422 aserciones; son las 33 pruebas anteriores más seis casos básicos nuevos. Pint en 76 archivos, build Vite, HTTP, MongoDB/Redis y smoke de worker/correo aprobados. Scheduler y worker reiniciados para cargar ProcessEvents. El ciclo respeta timeout de 50 segundos por job, inferior al plazo de recuperación de Redis. No se ejecutaron cobros ni envíos reales. La edición del organizador también aplica la Policy de vencimiento, aun si la purga está pendiente.

Se integraron los pendientes funcionales anteriores. Scheduler encola ProcessEvents; worker ejecuta con exclusión mutua. Administración requiere MFA, registra motivos y permite moderación y reintentos inciertos explícitos. Los fallos de conexión anteriores al envío tienen backoff; los ambiguos requieren revisión. Se conservan todos los archivos reemplazados en el inventario privado del evento para purgarlos al cerrar.

Prueba integrada básica: creación/publicación, portada recodificada, invitación y OTP, RSVP con acompañante, reserva de unidades, acceso privado, exclusión de identidad de invitado en vista organizadora y cierre con dos notificaciones y borrado de imagen; 23 aserciones aprobadas. No se añadieron baterías extensas de pruebas nuevas. Ver OPERACION_Y_PRIVACIDAD.md para recuperación, límites y decisiones de lanzamiento.

## F8 — Bloqueada

Sección informativa de aportes disponible en /contribute, sin cobros ni publicidad. Se solicitó al usuario proveedor y monto/modalidad. No hay checkout ni webhook que pueda aprobar operaciones sin verificación del proveedor. No se marca terminada esta fase por mostrar una pantalla informativa.

## Mejora visual — 23/12/2026

Diseño responsivo con paleta pastel de baby shower, ilustración SVG propia, marca compartida y nueva portada. Navegación y formularios unificados; panel de eventos con tarjetas/estado vacío, galería de regalos con disponibilidad, filtros agrupados, editor de regalos a dos columnas y estadísticas de invitados. Se conservan los flujos existentes y el aislamiento de entornos.

Comprobación básica: build Vite de todos los componentes y suite existente (39 pruebas, 422 aserciones) aprobados; Pint y comprobaciones de entorno. Revisión visual de portada escritorio/móvil y registro en móvil hasta 320 px, sin desbordamiento horizontal en las vistas revisadas. Sin nuevas baterías de pruebas ni certificación de accesibilidad. Memoria actualizada; publicación solo en dev.

## Ajuste de registro — 23/12/2026

Bienvenida por cinco tarjetas con avance lateral y regreso, siete vínculos familiares/amistad, nombre y apellido, papitos condicionales y omisión independiente, correo y contraseña con botón para verla sin repetirla. Perfil familiar cifrado y privado, incluido en exportación propia; validación de servidor y descarte de respuestas omitidas. Cuentas existentes y recuperación de contraseña conservadas. Aviso de privacidad actualizado.

40 pruebas/439 aserciones aprobadas (un caso nuevo y ajustes a los existentes), Pint y build correctos. Docker dev levantado, /register HTTP 200. No hubo revisión visual automatizada: navegador integrado no disponible. Memoria actualizada; cambios destinados a dev.

## Corrección de español e identidad Ulfito — 23/12/2026

Restauradas tildes, ñ, signos e iconos que se habían sustituido por ? en el registro y en textos del incremento anterior. Fuentes UTF-8 y contenido compilado servido verificados. Ulfito, rostro oficial, integrado en marca compartida, portada, bienvenida de registro y panel vacío; originales preservados y derivados ligeros responsivos generados mediante scripts/prepare-ulfito.php.

Build, Pint y 13 pruebas/142 aserciones aprobados. Caso existente de datos familiares verificado con nombres españoles acentuados (17 aserciones). Páginas e imágenes HTTP 200, UTF-8 correcto. Navegador no disponible: revisión visual pendiente del usuario. Aplicación dev queda levantada y memoria actualizada.

## Celebración por tarjetas — 23/12/2026

Creación y edición con nueve tarjetas, Ulfito, lenguaje cercano, progreso y revisión antes de guardar. Nombre del bebé opcional, niño/niña/sorpresa, fecha/hora, lugar, estimación de personas, acompañantes, bienvenida, instrucciones y recordatorio opcional. Título propuesto editable; nuevo evento queda en borrador. Zona del navegador al crear y zona original al editar. Estimación independiente del cupo máximo, que solo se activa por elección expresa. Datos nuevos opcionales y compatibles con eventos anteriores.

Pint y build correctos; tres pruebas básicas/64 aserciones aprobadas entre gestión y recorrido integrado. Texto compilado UTF-8 verificado por HTTP; Docker dev saludable. Sin revisión visual automatizada. Memoria actualizada y publicación únicamente en dev.

## Regalos con cuatro campos e importación — 23/12/2026

Formulario y catálogo simplificados a nombre, descripción, cantidad e imagen. Enlace opcional para proponer nombre/descripción/imagen con vista previa editable; cantidad siempre elegida por el usuario. Si falla la tienda, queda disponible la carga manual. Imágenes validadas/recodificadas y privadas al guardar; sin temporales persistidos al importar. Se mantienen reservas, recepción y purga. Descarga protegida por validaciones de destino, DNS fijado, límites y permisos; excepción explícita solicitada a la restricción histórica de descargas remotas.

44 pruebas/490 aserciones, Pint y build aprobados; solo tres casos básicos nuevos. Sitios externos simulados en pruebas, sin prometer acceso a Motherna ni a cualquier tienda. Sin revisión visual automatizada. Memoria actualizada; aplicación disponible en dev y publicación solo a dev.

## Plantillas de correo — 23/12/2026

Correos unificados con colores pastel, Ulfito adjunto inline, mensajes cálidos, CTA, enlace alternativo, OTP destacado y versión de texto simple. Incluye verificación, recuperación, invitación/código, recordatorios/actualizaciones y cierre. Conservados enlaces, vigencias y protección de datos; HTML escapado y enlaces íntegros en plain text.

Tres pruebas básicas/51 aserciones aprobadas y Pint correcto. Seis muestras enviadas exclusivamente a Mailpit, disponibles en localhost:8025; script de previsualización con bloqueo fuera de dev/local/Mailpit. Worker y scheduler reiniciados. Memoria actualizada y publicación a dev.

## Lista y eliminación de regalos — 23/12/2026

Guardado con retorno explícito a la lista actualizada; limpieza del formulario, imagen y enlace y foco para el siguiente regalo. Botón Eliminar con confirmación; permisos y restricciones de reservas/recibidos verificados en transacción. Imágenes inaccesibles al eliminar la ficha e inventariadas para purga de evento. Siete pruebas básicas/114 aserciones, Pint y build aprobados. Memoria actualizada y publicación a dev.

## Extracción de referencias — 23/12/2026

Investigación documentada en IMPORTACION_REGALOS.md y mejoras del parser, API Shopify permitida, variantes, caché, pausas y diagnósticos. Docker reconstruido con WebP, que faltaba en GD. 49 pruebas/592 aserciones aprobadas y revalidación específica Shopify tras ajuste de conservación de parciales. Sin navegador renderizado configurado.

Las cuatro muestras reales siguen limitadas: Motherna/Minibee 429, Falabella 403, Mercado Libre página interactiva sin producto. No se declara solucionada su importación automática. Se mantienen referencia/manual y se documenta el diseño pendiente para renderizado o acceso autorizado. Memoria actualizada; publicación solo dev.
