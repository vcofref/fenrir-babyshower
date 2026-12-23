# Memoria del proyecto — Fenrir Baby Shower

Actualizada: 23/12/2026, America/Santiago. Verificar Git/Docker al retomar; no guardar secretos aquí.

## Acuerdo de trabajo

Avanzar las fases de forma continua. Al cerrar cada incremento: revisar, realizar pruebas básicas, corregir, actualizar documentación/memoria y publicar en **dev**. Promover a qa/main únicamente a petición del usuario. No ampliar innecesariamente la batería de pruebas. No usar datos reales ni enviar correo real desde pruebas.

## Fuentes

- CONTEXTO_PROYECTO_BABY_SHOWER.md: RF-01 a RF-09 y aceptación.
- PLAN_DE_TRABAJO.md: alcance y dependencias; sus criterios extensos de QA no equivalen a comprobaciones realizadas.
- AVANCE_FASES.md: estado consolidado F2–F8 e historial de incrementos.
- F1_ACCESO_Y_VALIDACION.md: entrega histórica de autenticación.
- OPERACION_Y_PRIVACIDAD.md: cierre, datos, incidentes y procedimiento de restauración.
- README.md: arranque y operación. dependency-audit.json: auditoría registrada.

## Stack y reglas obligatorias

Laravel 11/PHP 8.3, Vue 3/Inertia/Vite/Tailwind, integración oficial MongoDB con replica set, Redis para sesiones/cache/colas, archivos privados y Mailpit local. Mantener el stack solicitado salvo autorización. No app híbrida, marketplace ni SQL implícito. Backend aplica permisos, cantidades y vencimiento; el enlace no autoriza por sí solo.

Cada cuenta puede organizar e integrar eventos diferentes. Solo el invitado ve su propia relación con regalos; organizador/admin no reciben reservantes. RSVP no exige reserva. No superar cantidades solicitadas; recibido no libera unidades. Eliminar datos del evento diez días calendario locales después de celebrarse, preservando cuentas globales y otros eventos.

## Implementado en dev

- F0: Docker, GitHub, entornos y CI/protecciones.
- F1: registro/correo normalizado, verificación firmada, recuperación con broker/cache, sesiones versionadas y revocables, MFA Fortify y acceso por membresía/invitación OTP. Admin requiere MFA y soporte con motivo auditado. No hay administrador predeterminado; account:make-admin opera sobre una cuenta verificada y revoca sesiones.
- F2: CRUD previo a celebración, publicación/cancelación, UTC/zona IANA, retención, portada privada y avisos de actualización.
- F3: invitación por correo, reenvío con rotación, revocación, cambio de contacto, reinvitación explícita con nueva verificación, RSVP/cupos transaccionales y recordatorios configurables.
- F4: fichas/variantes/cantidades/categorías/prioridad/orden, referencia externa, imágenes privadas recodificadas sin EXIF y advertencias de fichas repetidas.
- F5: reservas por cantidad absoluta con comparación del valor anterior y transacción MongoDB; serialización mediante documento del evento, liberación, recibido agregado, filtros y Mis regalos.
- F6: Scheduler encola ProcessEvents cada minuto; worker prepara outbox cifrado, congela y purga, verifica el borrado y habilita agradecimientos individuales. Recuperación por fases. Fallos conocidos de conexión reintentan con backoff; resultados ambiguos requieren decisión administrativa para no duplicar envíos.
- F7: panel organizador/invitado, administración con métricas/moderación auditada/entregas inciertas/último mantenimiento; exportación de datos propios y corrección de nombre; aviso informativo del piloto, documentación operativa y prueba integrada básica.

Estos puntos describen implementación funcional local y validación básica, no una certificación de carga/concurrencia, WCAG, todos los navegadores, restauración externa o piloto real. No presentar el producto como listo para datos reales en Internet.

## Decisiones de esta entrega

Cancelación revoca acceso y programa purga inmediata, sin agradecimiento de celebración. Después del inicio se bloquean reservas y cambios RSVP; se permite consulta/recepción hasta vencer. Revocar no libera silenciosamente regalos comprometidos. Reinvitar conserva el acceso revocado hasta verificar un código nuevo.

Defaults del piloto: outbox mínimo cifrado 72 horas; registro técnico de cierre siete días. Motivos privados de soporte se suprimen al purgar el evento. Valores de política requieren revisión definitiva antes de lanzamiento.

Las imágenes reemplazadas permanecen inventariadas para purgarlas junto al evento. Cargas hasta 5 MB y 24 MP; PHP configurado upload_max_filesize=5M, post_max_size=8M, memory_limit=256M. Cambios de ini requieren reconstruir imagen. Job de mantenimiento timeout 50 s, menor al retry_after de Redis.

## Entornos y Git

Repositorio: https://github.com/vcofref/fenrir-babyshower.git. Rama de trabajo dev.

- dev: APP_ENV local, web localhost:8080, Mailpit localhost:8025; checkout principal.
- qa: APP_ENV qa, web localhost:8081, Mailpit localhost:8026; worktree detached ../BabyShower-environments/qa, versión F0 f623408.
- main: APP_ENV production (simulación local), web localhost:8082, Mailpit localhost:8027; worktree detached ../BabyShower-environments/main, versión F0 6121147.

Cada entorno tiene base/volúmenes/cookie/prefijos/claves propios. Sus .env efectivos nunca se versionan. QA/main no reciben cambios de dev por compartir checkout: se aislaron en worktrees. No actualizarlos ni promover sin petición.

main/qa exigen PR y checks foundation/promotion, rama actualizada y conversaciones resueltas; no force-push/borrado, administradores incluidos. Aprobaciones externas mínimas 0 para un único mantenedor. GitHub Environments restringidos a sus ramas. python scripts/github-governance.py verifica esa configuración.

## Validación y operación

39 pruebas/422 aserciones aprobadas: 33 anteriores y seis nuevas básicas. Pint en 76 archivos, build Vite, HTTP, MongoDB/Redis y smoke de worker/correo correctos. Recorrido integrado comprobado: publicar, portada, invitación/OTP, RSVP, reservar, privacidad del organizador, purga de imágenes y dos notificaciones. No se enviaron correos reales. Edición/portada/cancelación del propietario también comprueban la Policy y vencimiento.

La integración detectó una caché de Pint que omitía una modificación de formato. Se corrigió el archivo y verify.ps1 usa una ruta de caché nueva por ejecución; la validación independiente de los 76 archivos aprobó. No atribuir aprobación remota a los commits intermedios fallidos.

Arrancar: scripts/start.ps1 -Environment dev. Verificar: scripts/verify.ps1 -Environment dev. Pruebas usan babyshower_testing y correo fake/array, con guardia de nombre de base antes de limpiar. events:lifecycle permite ejecución manual; Scheduler/worker están reiniciados y ejecutando ProcessEvents. Evitar down -v: elimina datos locales.

## Bloqueos y próximos pasos

**F8 pendiente:** se solicitó proveedor de pagos y monto/modalidad; no hay respuesta todavía ni credenciales sandbox. /contribute es informativa: no checkout, webhook, cobros ni publicidad. No aprobar operaciones desde retornos de navegador ni simular una pasarela para declarar terminada la fase. Usar SDK oficial y credenciales privadas cuando se defina proveedor.

Auditoría vigente registrada: 46 avisos en Laravel (35), MongoDB Laravel (9) y Fortify (2). Se mantuvo el stack solicitado con excepciones de comando --no-blocking, sin desactivar auditorías globales. Rutas automáticas Fortify desactivadas; componentes MFA con controladores propios. Resolver el stack antes de producción real.

Pendientes externos: responsable/contacto legal, proveedores, política comercial de aportes, infraestructura/dominios/TLS/secretos, retención definitiva, restauración ensayada y piloto autorizado. No declarar desarrollo 100% completo mientras F8 esté bloqueada; distinguir validación básica aprobada de verificaciones externas no realizadas.

## Interfaz pastel — 23/12/2026

Solicitud: diseño moderno, responsivo e inspirado en una celebración de baby shower. Identidad crema/rosa/lavanda/salvia con tipografía serif en títulos y sans local en textos; sin fuentes, imágenes remotas ni nuevas dependencias. Logo compartido BrandMark y arte SVG decorativo CelebrationArt (oso, globos, regalos). Portada completa con pasos reales y CTA; enlaces respetan sesión autenticada. El indicador de entorno sigue visible fuera de main.

AccountLayout aplica navegación, encabezados, formularios y pie comunes a las pantallas de cuenta, acceso, eventos, errores y administración. Dashboard usa tarjetas y estado vacío; evento privado usa detalles agrupados, filtros y fichas con disponibilidad visual; gestión de regalos en dos columnas y estadísticas de invitados en tarjetas. Se conservan rutas, permisos y acciones existentes. No se añadieron funciones de pagos.

Validación visual básica en navegador: portada de escritorio (1280 px) y móvil (390 px), registro móvil (390 y 320 px) y navegación hacia registro/login; anchos inspeccionados sin desbordamiento horizontal. No se certificó WCAG ni se revisaron visualmente todas las pantallas privadas; sí se compilaron todos los componentes. Foco visible, controles táctiles, textos oscuros y prefers-reduced-motion. Se ejecutó scripts/verify.ps1 en dev: 39 pruebas existentes/422 aserciones, Pint, build y smoke/HTTP. No se amplió la batería de pruebas.

## Registro cercano por tarjetas — 23/12/2026

RegistrationJourney reemplaza únicamente el registro básico: cinco tarjetas con transición lateral y progreso (vínculo, nombre/apellido, papitos, correo, contraseña). Siete vínculos: mamita, papito, abu, tata, tía/tío, otro familiar y amistad de la familia. Para mamita pregunta solo papito; para papito solo mamita; otros vínculos preguntan ambos. Cada nombre tiene checkbox independiente «Prefiero no decirlo», que vacía/deshabilita el campo y lo excluye en servidor. Cambiar vínculo elimina las respuestas previas de papitos. Permite volver sin perder el resto de respuestas; protege contra doble avance durante la transición. No guarda borradores ni contraseñas en localStorage.

Registro solicita first_name/last_name (49 caracteres cada uno) y conserva name concatenado compatible con el resto de la app. registration_profile en User guarda vínculo/nombres de origen y nombres opcionales de papitos cifrados (encrypted:array), oculto de serialización y compartición Inertia; disponible en exportación privada propia. MongoDB no necesita migración de estructura; cuentas existentes siguen funcionando. El perfil familiar persiste con la cuenta global, no con un evento. Aviso de privacidad actualizado. No solicita password_confirmation en POST /register; recuperación de contraseña conserva su confirmación. Botón Ver/Ocultar contraseña en último paso, política existente de 12 caracteres/mayúsculas/minúsculas/números conservada. Backend valida todos los campos y descarta nombres omitidos o inaplicables.

Validación básica: 40 pruebas/439 aserciones (un caso adicional sobre perfil, privacidad y omisiones), build Vite y Pint de los cinco PHP modificados aprobados. GET /register devuelve 200 y los siete servicios dev están saludables. Docker Desktop estaba apagado y se inició. Navegador integrado no disponible en esta sesión: no se declara revisión visual del nuevo recorrido. Aplicación debe quedar levantada para revisión del usuario en http://localhost:8080/register. Publicar incremento únicamente a dev.

## Español y Ulfito — 23/12/2026

Se corrigieron caracteres perdidos del incremento de registro: había signos ? literales en lugar de tildes, ñ, signos de apertura e iconos. No era falta de charset HTTP: HTML y fuentes ya usaban UTF-8. También se restauraron el aviso de privacidad y las notas de este registro. Al escribir desde PowerShell evitar canalizar contenido Unicode con una codificación de consola incompatible; usar apply_patch o pasar contenido JSON escapado y escribir explícitamente UTF-8. Comprobar el contenido servido, además de compilar.

Ulfito es el rostro oficial según decisión del usuario. Se conservaron las seis referencias originales de docs/imagenes y se generaron copias JPEG optimizadas en public/images/ulfito (240/480/768 px, calidad 85) con scripts/prepare-ulfito.php, sin cambiar su apariencia. Ulfito.vue usa srcset/sizes, dimensiones y carga diferida salvo imágenes principales. BrandMark usa su retrato en toda la web; portada reemplaza el osito SVG con Ulfito, registro muestra a Ulfito abrazando un peluche y dashboard vacío lo muestra jugando. No inventar otra mascota ni sustituir sus rasgos en futuras iteraciones.

Validación básica: build Vite aprobado; 13 pruebas de acceso/142 aserciones y Pint correctos. El caso existente de perfil se ajustó a María Muñoz y Ángela Peña; su comprobación de persistencia/cifrado aprobó (17 aserciones), sin añadir otra batería de pruebas. Escaneo de fuentes sin caracteres de sustitución/mojibake ni interrogaciones dentro de palabras. El JavaScript compilado servido por HTTP contiene vínculo/bebé/contraseña/sonreír correctos. HTTP 200 en portada, registro, privacidad e imágenes; charset=utf-8. Navegador y automatización nativa siguen indisponibles, por lo que no se declara inspección visual del nuevo diseño. Dev permanece levantado en localhost:8080; publicar solo a dev.

## Creación de eventos por tarjetas — 23/12/2026

EventJourney.vue reemplaza el formulario de Events/Edit tanto para crear como editar: nueve tarjetas (nombre del bebé opcional, niño/niña/sorpresa, fecha/hora, lugar, estimación y acompañantes, mensajito de bienvenida, indicaciones de llegada, recordatorio, revisión final). Lenguaje cercano y maternal, Ulfito jugando como acompañante, progreso, regreso y transición lateral con movimiento reducido. Crear guarda un borrador privado; no publica ni invita automáticamente. Título propuesto a partir del nombre del bebé y editable en la revisión. Las opciones de omisión vacían los textos correspondientes.

Zona horaria IANA detectada por Intl del navegador al crear, con fallback configurado en servidor. Al editar se conserva la zona del evento; solo se muestra un campo de corrección si el servidor rechaza la zona detectada. Fecha futura/inexistente devuelve error en local_start para volver a su tarjeta. Backend sigue convirtiendo a UTC y calculando diez días calendario locales para purga.

Campos nuevos opcionales en MongoDB: baby_name, baby_sex (boy/girl/surprise), estimated_guests (entero). Cuentas/eventos anteriores y payloads existentes siguen funcionando sin migración de esquema. estimated_guests es orientativo y NO limita RSVP. Checkbox separado aplica ese número como capacity; conserva las restricciones transaccionales de confirmaciones y acompañantes existentes. Datos de bebé se proyectan solo en edición y vista privada autorizada, y se purgan con el evento. No se recopila fecha de nacimiento ni datos médicos. Recordatorios 24/48/72/168 h o desactivados (0); se preservan otros valores válidos ya configurados al editar.

Validación básica de este incremento: dos pruebas de EventManagementTest (41 aserciones, un caso nuevo con nombre/ñ, zona Europe/Madrid, datos opcionales y errores) y recorrido BasicJourneyTest (23 aserciones) aprobados. Pint de cuatro PHP y build Vite aprobados. Comprobado UTF-8 del módulo compilado servido por HTTP 200; siete servicios dev saludables. Sin revisión visual automatizada en navegador. Memoria actualizada y publicar solo a dev; aplicación queda levantada.

## Ajuste del resumen de recordatorio — 23/12/2026

El paso 9 de EventJourney muestra el recordatorio en días (1 día, 2/3/7 días antes), con formato es-CL y singular/plural. Conserva la unidad de horas que espera el servidor. Recordatorio desactivado sigue indicando «Sin recordatorio»; valores antiguos parciales se expresan como días decimales. Build Vite aprobado; cambio de presentación sin nueva batería de pruebas. Publicar a dev.

## Regalos simples e importación desde enlace — 23/12/2026

Decisión del usuario: cada regalo muestra/edita únicamente nombre, descripción, cantidad e imagen. GiftEditor reemplaza el formulario anterior; se retiran marca, variante, unidad, precio, prioridad, categoría, notas, orden y estado de las pantallas y de las proyecciones de catálogo. Se conservan las propiedades históricas en MongoDB y la compatibilidad de payloads previos; las nuevas altas reciben defaults internos. La descripción permite indicar talla/color. Filtros de disponibles/Mis regalos y acciones de reserva/recepción se conservan. Cantidad no puede bajar de lo reservado, con error de campo.

Completar desde enlace es ayuda opcional: POST /events/{event}/gift-preview, solo organizador autorizado antes del inicio, limitado por throttle. GiftLinkService lee JSON-LD Product (incluye @graph) y Open Graph como respaldo; obtiene texto plano y una imagen, sin precio ni cantidad. No usa JavaScript del sitio ni sesiones del usuario. Cantidad siempre manual; se revisa todo antes de guardar. Si una tienda responde 429, falla o bloquea la consulta, se permite carga manual sin impedir guardar.

Esta solicitud autoriza una excepción concreta a la regla histórica «no descargar URLs remotas»: solo el importador protegido. HTTPS/443 público, DNS validado y dirección IPv4 fijada a cURL, sin proxies del entorno; validación repetida por redirección (máximo dos). Sin IPs literales, direcciones privadas/reservadas, credenciales en URL ni acceso a servicios locales. Plazos de conexión/transferencia y límites de descarga (HTML 1 MB, imagen 5 MB), tipos raster y 24 MP. SVG no admitido. PrivateImageService recodifica JPEG y quita metadatos. La vista previa devuelve imagen recodificada en data URI, sin dejar temporales persistidos; se convierte a archivo local del formulario y solo se almacena en privado al guardar. Reemplazos siguen inventariados para purga del evento. No se guarda el enlace como atributo visible del regalo.

Validación de este incremento: 44 pruebas existentes/490 aserciones aprobadas, tres casos nuevos básicos (extracción+imagen sin borrador, destinos privados/redirecciones, tienda bloqueada+alta/edición con cuatro campos+permisos), build Vite y Pint correctos. Las consultas externas de prueba usan Http::fake, sin reintentar el bloqueo real de Motherna ni declarar compatibilidad garantizada con esa tienda. No hubo revisión visual de navegador. App dev sigue levantada; actualizar memoria y publicar solo dev.

## URL de referencia del regalo — 23/12/2026

A petición del usuario, se amplía la ficha a cinco datos: nombre, descripción, cantidad, imagen y URL de referencia opcional. GiftEditor permite escribir/editar el enlace y lo copia desde el importador incluso si la tienda bloquea la lectura; así se conserva la referencia para carga manual. Se guarda en reference_url (validación HTTP/HTTPS existente), se devuelve en gestión/vista privada y GiftCard muestra «Ver referencia del regalo» en pestaña nueva con noopener/noreferrer. Sustituye la decisión inmediatamente anterior de no persistir/mostrar el enlace. Pint, cuatro pruebas de regalos/39 aserciones y build Vite aprobados; se verificó persistencia y proyección del enlace sin añadir casos nuevos. Publicar solo dev.

## Correos cálidos con Ulfito — 23/12/2026

Plantillas compartidas resources/views/emails/message.blade.php y message-text.blade.php: diseño de tablas/estilos inline, crema/salvia/lavanda, títulos serif, encabezado Fenrir, Ulfito, preencabezado, CTA, URL alternativa, código destacado, aviso de seguridad y cierre cercano. Imagen adjunta por CID (sin peticiones externas ni tracking). Adaptación móvil básica; no se certificó compatibilidad en todos los clientes de correo.

CelebrationMail configura MailMessage y avisos del outbox. Verificación, recuperación, invitación y OTP usan la misma identidad; recordatorios, actualizaciones y agradecimientos también. Enlaces firmados, tokens, destinatarios, colas cifradas y plazos conservados. Versión text/plain imprime enlaces sin escapado HTML para no convertir & en &amp; y romper firmas; HTML escapa textos del organizador. OTP conserva ceros iniciales. Outbox nuevo guarda url separada del texto; se recupera el enlace del formato antiguo al renderizar avisos pendientes. Cierres se identifican con kind=thankyou y se reconoce el legado sin kind; siguen enviándose únicamente después de purga verificada.

Validación básica: tres pruebas seleccionadas/51 aserciones (plantillas, recorrido y cierre), Pint de nueve PHP, envío de seis muestras SMTP a Mailpit con imagen inline y alternativa plain text. Solo un caso nuevo de plantillas; no se amplió innecesariamente la batería. No se enviaron correos reales. scripts/preview-emails.php tiene guardias dev/local + SMTP mailpit, usa destinatario reservado preview@example.test y enlaces/código de demostración sin acceso real. Seis muestras visibles en localhost:8025 con asunto [Vista previa]. Worker/scheduler reiniciados para cargar cambios. Sin inspección visual automatizada en navegador. Actualizar/publicar solo dev.

## Botones de cabecera — 23/12/2026

Mis eventos tiene fondo salvia, icono de calendario y estado activo; Salir usa fondo durazno e icono de salida. Bordes redondeados, sombra suave, estados hover/pressed/foco y área táctil de 46 px. En cuentas, debajo de 420 px la navegación ocupa otra fila para evitar apretar marca/botones. Acceso de portada y login usa el mismo estilo. Logout conserva POST. Build Vite y diff --check aprobados; ajuste visual sin nuevas pruebas automatizadas ni inspección visual de navegador. Publicar dev.

## Guardado y eliminación de regalos — 23/12/2026

Guardado redirige explícitamente a /events/{id}/gifts para recibir la lista actualizada, independiente del Referer. Índice devuelve array consecutivo con values() y orden por posición/creación. GiftEditor restablece explícitamente defaults vacíos antes de reset(), limpia enlace, imagen/archivo, errores y edición; muestra confirmación y enfoca Nombre para continuar. No limpia el formulario cuando hay errores de validación. Evita mutaciones simultáneas durante guardado/importación/eliminación.

Botón Eliminar regalo con confirmación, estado de procesamiento y explicación si no está permitido. DELETE del regalo exige dueño, evento correcto, acceso vigente e inicio futuro. Transacción serializada por evento, igual que reservas: rechaza reserved_qty>0, received_qty>0 o registros de reserva con cantidad positiva; limpia reservas cero y elimina la ficha. Imagen deja de ser accesible por su ruta privada, pero permanece inventariada en asset_keys para la purga programada, como las imágenes reemplazadas. No se borran compromisos silenciosamente.

Validación básica: siete pruebas seleccionadas/114 aserciones (regalos, reservas y recorrido) y build Vite aprobados; Pint en tres PHP. Un caso nuevo cubre dos altas consecutivas/lista fresca, permisos/evento ajeno, reservas/recibidos protegidos y eliminación/refresco/inventario de imagen. No se hizo revisión visual automatizada del formulario en navegador. App permanece levantada; publicar a dev.

## Importador por capas e investigación de tiendas — 23/12/2026

Ver IMPORTACION_REGALOS.md para diagnóstico real y fuentes. ProductMetadataService amplía JSON-LD/microdatos/OG/Twitter/DOM y evita valores vacíos; GiftLinkService añade API pública Shopify tras HTML permitido, variante, varias imágenes, gzip/charset, HTML 3 MB, caché 10 min y cooldown 403/429 con Retry-After. Se normaliza seguimiento sin perder variant/pdp_filters. GiftImportException permite mensajes concretos. No se usa la API alternativa si la página inicial devuelve 403/429; si falla la API opcional se conserva el HTML útil. No hay navegador renderizado ni proveedor externo configurado.

Se detectó que GD no soportaba WebP aunque se aceptaba ese MIME. Dockerfile incorpora libwebp-dev/--with-webp; imagen dev reconstruida y app/worker/scheduler recreados. Funciones de codificación/decodificación confirmadas. No se modifican qa/main.

Resultado REAL de las muestras del usuario en la app: Motherna y Minibee rate_limited (429), Falabella blocked (403), Mercado Libre interactive_page (200 sin metadatos de producto). Ninguna se pudo importar automáticamente en este entorno. No presentar pruebas simuladas como importaciones reales exitosas. Para más cobertura se necesita evaluar navegador aislado o integración autorizada; no se ha implementado y no garantiza vencer bloqueos. Credenciales/consumo de un proveedor gestionado siguen sin definir.

Validación: suite 49 pruebas/592 aserciones aprobada, tres casos nuevos básicos; tras reforzar manejo de fallo opcional Shopify se revalidó ese caso con 13 aserciones. Pint correcto; /up 200. scripts/diagnose-gift-links.php recibe hasta cinco URLs JSON por stdin, solo dev/local, e imprime host/motivo/presencia de datos sin imágenes ni secretos. Conservada creación manual, URL de referencia y copia privada de imagen. Publicar a dev y dejar servicios levantados.
