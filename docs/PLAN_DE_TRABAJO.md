# Plan de trabajo — Fenrir Baby Shower

Fecha: 22/12/2026. Fuente funcional: `CONTEXTO_PROYECTO_BABY_SHOWER.md` v1.0.

**Actualización de ejecución:** F2–F6 cuentan con incrementos funcionales publicados y la integración F7 cubre el recorrido básico. El usuario redujo el alcance de validación a pruebas básicas; las comprobaciones extensas enumeradas más abajo siguen como criterios de lanzamiento no certificados. Estado detallado y limitaciones: [AVANCE_FASES.md](AVANCE_FASES.md). F8 está bloqueada por proveedor/monto/modalidad y credenciales sandbox; no está completada.

## 1. Diagnóstico del proyecto recibido

**Estado: completado.** Inventario del proyecto recibido documentado y contrastado con la base implementada. El diagnóstico siguiente describe el estado de recepción, no funcionalidades actuales.

Se recibió un esqueleto Laravel 11 con PHP local 8.3.22, Composer lock, Vite 6 y Tailwind 3. No existía repositorio Git, Dockerfile, Compose, Vue, Inertia ni integración MongoDB. La portada era la bienvenida de Laravel. Las migraciones de usuarios, sesiones, cache y trabajos eran relacionales. No existían modelos/controladores de eventos, invitaciones, regalos o reservas, ni pruebas del dominio. `vendor` estaba instalado localmente; no debe versionarse.

Las pruebas iniciales eran las de ejemplo de Laravel. No constituyen evidencia de cumplimiento de los 20 casos de aceptación. El archivo `.env` recibido se conserva privado y no se publica.

## 2. Entrega de esta primera instancia (F0)

**Estado: completado para desarrollo local.** Evidencia y comandos de reproducción en [VALIDACION_INICIAL.md](VALIDACION_INICIAL.md). La auditoría de dependencias mantiene una excepción explícita que bloquea producción real.

- [x] Inicializar Git y conectar `https://github.com/vcofref/fenrir-babyshower.git`.
- [x] Crear `main`, `qa`, `dev`; mantener una configuración común parametrizada, sin código divergente por entorno.
- [x] Docker: PHP 8.3 FPM/Composer, Nginx, MongoDB 7 replica set de un nodo, inicializador recuperable, Redis con AOF, worker Laravel, scheduler y Mailpit. Node 22 es un contenedor de herramientas para instalar/compilar; no requiere proceso permanente cuando se sirve el build de Vite.
- [x] Instalar adaptadores oficiales MongoDB e Inertia compatibles con Laravel 11 y Vue 3; generar ambos lockfiles.
- [x] Sustituir migraciones SQL del esqueleto por una colección de usuarios MongoDB. Sesiones/cache/colas utilizan Redis; los fallos de trabajos se registran en archivo privado persistente. El outbox durable de negocio se implementará en F6.
- [x] Portada mínima Vue/Inertia que identifica dev/qa; `main` oculta la etiqueta pública. No presenta flujos aún inexistentes como funcionales.
- [x] Plantillas sin secretos y script reproducible de arranque para cada entorno.
- [x] Validar build, pruebas base, acceso HTTP, MongoDB/transacciones, Redis, correo, worker y scheduler; registrar resultados reales en `VALIDACION_INICIAL.md`.

Esta entrega habilita desarrollo; no implementa los RF completos ni equivale a publicar una aplicación productiva en Internet.

## 3. Entornos y promoción

**Estado: completado para el alcance local y la promoción en GitHub.** Procedimiento operativo en [ENTORNOS_Y_PROMOCION.md](ENTORNOS_Y_PROMOCION.md). El despliegue a infraestructura externa queda fuera de esta entrega porque no hay servidores/dominios definidos.

| Rama | APP_ENV | DEPLOY_ENV | Archivo privado | Puerto web local | Correo local |
|---|---|---|---|---|---|
| dev | local | dev | environments/dev.env | 8080 | 8025 |
| qa | qa | qa | environments/qa.env | 8081 | 8026 |
| main | production | main | environments/main.env | 8082 | 8027 |

Compose crea redes y volúmenes por proyecto (`babyshower-dev`, `babyshower-qa`, `babyshower-main`). Cada entorno tiene base, prefijo Redis, cookie y APP_KEY propios. Las ramas no seleccionan automáticamente credenciales: el operador/CI elige explícitamente la plantilla al desplegar. Cambiar de rama nunca cambia el entorno de un contenedor ya creado.

Los tres perfiles son simulaciones locales aisladas en datos, enlazadas a loopback y sin correo real. Comparten el checkout y `public/build`: para ejecutar versiones de código distintas simultáneamente deben usarse clones/worktrees separados y puertos propios. `bootstrap/cache` tiene un volumen por entorno y la imagen PHP se etiqueta por perfil, evitando compartir cache de configuración o sobrescribir la etiqueta de otro entorno. Despliegues reales requieren artefactos inmutables, secretos externos, TLS, MongoDB autenticado, Redis protegido y almacenamiento privado con copias verificadas. No exponer directamente este Compose a Internet.

Flujo: `feature/*` desde dev → PR a dev → PR dev a qa → aceptación → PR qa a main. Correcciones urgentes `hotfix/*` desde main entran por PR a main y se reintegran por PR main a qa/dev. `main` y `qa` requieren PR, checks `foundation` y `promotion`, rama actualizada y conversaciones resueltas; se impiden force-push y borrado, también para administradores. No se exige aprobación de un segundo revisor mientras exista un único mantenedor. CI comprueba infraestructura real, reglas de promoción, build y pruebas; publica la auditoría de dependencias con su excepción explícita. No se configura despliegue automático sin servidores/dominios/secretos definidos.

## 4. Backlog detallado, en orden de dependencia

Las funciones indicadas son contratos de servicio propuestos; sus nombres finales pueden ajustarse manteniendo las reglas del documento.

### F1. Acceso, cuentas y autorización (RF-01 y RF-06)

**Estado: completado en dev.** Implementación, límites y evidencia en [F1_ACCESO_Y_VALIDACION.md](F1_ACCESO_Y_VALIDACION.md). La creación/edición de eventos y la interfaz organizadora de invitaciones siguen en F2/F3. RF-06 sobre reservas se completará con F5.

Dependencia: F0. Estimación: 5–7 jornadas.

- [x] Usuario con correo normalizado único, estado, verificación y rol global; factory y pruebas sobre MongoDB; migración de normalización e índices.
- [x] Registro, verificación, recuperación, login/logout y expiración/revocación de sesiones.
- [x] `InvitationService::issueChallenge`, `verifyChallenge`, `resendChallenge`, `revoke`: contacto autorizado, código de un uso, vencimiento, intentos y reenvíos limitados.
- [x] Membresía por evento, Policy y middleware con actor, estado, membresía y expiración; sin rol global derivado de invitación.
- [x] MFA administrativo, soporte excepcional con motivo/auditoría y errores sin enumeración de cuentas.
- [x] Pantallas Vue de registro, acceso, verificación, recuperación, seguridad/MFA y portal privado.

Entrega: cuenta verificada y acceso privado por membresía; sin exposición de metadatos del evento a visitas anónimas.

Aceptación: CA-01, CA-02, CA-03, CA-20; verificar revocación y límites de intentos.

### F2. Administración de eventos (RF-02)

Dependencia: F1. Estimación: 4–6 jornadas.

1. Extender la colección `events` mínima de F1 con el modelo completo y validaciones; conservar índices de propietario, slug opaco único y estado/delete_at.
2. `EventService::create`, `update`, `publish`, `cancel`, `reschedule`; campos, validaciones y transiciones de estado explícitas.
3. Guardar instante UTC y zona IANA, por defecto America/Santiago; mostrar español de Chile.
4. Calcular `delete_at` como fecha/hora local +10 días calendario; mostrar vencimiento desde publicación. Impedir mover la fecha de eventos ya celebrados.
5. Vista del organizador para listado, formulario, resumen, portada privada y enlace compartible. Portal anónimo genérico sin información privada en HTML/OG/metadatos.
6. Cancelar revoca acceso y recordatorios; aplicar política de borrado cuando se resuelva la decisión pendiente.

Entrega: CRUD y publicación/cancelación de eventos propios con aislamiento por propietario.

Aceptación: CA-01, CA-03, CA-12; pruebas de cambios de horario estacional y fecha ya celebrada.

### F3. Invitaciones, RSVP y cupos (RF-03)

Dependencia: F1–F2. Estimación: 5–7 jornadas.

1. Extender las colecciones `invitations`/`memberships` de F1 para gestión organizadora/RSVP; conservar índices únicos evento-contacto y evento-usuario.
2. `InvitationService::create`, `resend`, `changeContact`, `revoke`, `accept`; nueva verificación al cambiar contacto.
3. Enviar invitación individual por correo; generar enlace para compartir que no sustituya la verificación.
4. `RsvpService::confirm`, `decline`, `updateCompanions`; estados independientes de reservas, límite de acompañantes y control concurrente de cupos.
5. Panel de invitados con pendientes/confirmados/rechazados, total personas esperadas y acciones de reenvío/revocación.
6. `ReminderService::schedule`, `dispatchDue`, `cancelPending`; deduplicación, solo membresías activas, cancelación al celebrar/cancelar/eliminar, recálculo al reprogramar.
7. Plantillas de invitación, código, cambio de fecha y recordatorio HTML/texto, sin datos de terceros ni trackers. Toda prueba usa Mailpit o transporte fake.

Entrega: invitación verificada, RSVP sin regalo obligatorio y recordatorios controlados.

Aceptación: CA-02, CA-11, CA-12, CA-20; pruebas de cupo concurrente y ausencia de recordatorios posteriores.

### F4. Fichas y archivos de regalos (RF-04)

Dependencia: F2. Estimación: 4–6 jornadas.

1. Modelo `Gift`, índices por evento, cantidades enteras y restricciones de recibido/reservado/solicitado.
2. `GiftService::create`, `update`, `reorder`, `setPriority`, `deactivate`; validar dueño y no reducir solicitado bajo reservado.
3. Campos completos: nombre, descripción, categoría, marca, modelo/talla/variante/color, unidad, imagen, URL, CLP referencial, prioridad y notas.
4. `PrivateImageService::store`, `thumbnail`, `serveAuthorized`, `delete`; validar tipo/tamaño, recodificar, quitar EXIF y almacenar en disco privado. No importar URLs arbitrarias ni servir imágenes remotas con rastreo.
5. Advertir posibles fichas duplicadas por nombre/variante, sin fusionar variantes distintas.
6. Cuadrícula, detalle y filtros por categoría/disponibilidad; agotados visibles. Formularios y estados vacío/error/carga accesibles.

Entrega: catálogo administrable, imágenes autorizadas y cantidades agregadas.

Aceptación: CA-09, CA-10, CA-19; comprobar archivos inválidos, acceso cruzado e intento de reducir cantidades.

### F5. Reservas y recepción (RF-05, RF-06)

Dependencia: F1–F4. Estimación: 6–9 jornadas.

1. Colección `reservations`, índice único regalo-membresía, versión y control de idempotencia.
2. `GiftReservationService::reserve`, `changeQuantity`, `release`, `listOwn`; transacción real MongoDB entre saldo y reserva, actualización condicional por disponibilidad y delta exacto.
3. Revalidar actor, membresía, estado/fecha de evento y ficha dentro de la operación. Serializar mutaciones contra transición de cierre/revocación.
4. Resolver concurrencia/commit ambiguo consultando operación previa; nunca devolver éxito por saldo obsoleto ni dejar escrituras parciales.
5. `GiftReceiptService::recordAggregateReceived`; recibido no libera unidades. Impedir liberar/reducir si deja recibido mayor al reservado hasta conciliación.
6. Selector de cantidad, confirmación, modificar/liberar y sección privada Mis regalos. Actualizar saldo y explicar conflictos.
7. Proyecciones explícitas: ni organizador ni invitados reciben relación reservante-regalo, identificadores o tiempos que faciliten inferencia en props/JSON/correos/exportaciones.

Entrega: reservas consistentes por cantidad y privacidad efectiva en backend/payloads.

Aceptación: CA-04 a CA-10. Reproducir escenario obligatorio de pañales y carrera de 5+6 unidades sobre saldo 10 en procesos paralelos contra replica set.

### F6. Cierre, eliminación y agradecimiento (RF-08, RF-09)

Dependencia: F2–F5. Estimación: 6–9 jornadas.

1. `EventLifecycleService::enterGracePeriod`, `claimExpired`, `prepareClosure`, `purge`, `verifyPurge`, `activateThankYouMessages`; índice estado/delete_at, claim con lease y progreso durable.
2. Scheduler busca `delete_at <= ahora`, recupera interrupciones y no requiere ejecutarse en el minuto exacto para retomar pendientes. Policies bloquean acceso desde el vencimiento independientemente del worker.
3. `notification_outbox` y `event_closures`: preparar destinatarios mínimos antes de purgar; congelar mutaciones; claves únicas para no duplicar cierres/notificaciones.
4. Eliminar evento, invitaciones, membresías/RSVP, regalos, reservas, avisos pendientes e imágenes. Verificar pasos antes de afirmar eliminación; preservar cuenta global y otros eventos.
5. `ThankYouService::eligibleRecipients`, `enqueueAfterPurge`, `retry`, `expirePayload`: organizador e invitados verificados/confirmados/participantes, sin exigir reserva. Deduplicar organizador y excluir pendientes/rechazados/revocados.
6. Correo individual por rol, HTML/texto y español de Chile. Intentar el día efectivo de purga; reintentos con backoff y estado incierto del proveedor sin prometer entrega exactamente una vez.
7. Suprimir payload mínimo tras plazo aprobado (propuesta 72h); métricas no identificables. Un fallo de correo no retiene el evento completo.
8. Ensayar reinicio de scheduler/worker, caída del proveedor, purga parcial de archivos, carreras cierre-reserva y restauración de backup sin reactivar expirados.

Entrega: cierre recuperable a 10 días con eliminación verificable y agradecimientos posteriores.

Aceptación: CA-12 a CA-17; pruebas con reloj controlado y datos sintéticos, incluyendo zona horaria.

### F7. Paneles, administración y piloto (RF-07 y calidad transversal)

Dependencia: F1–F6. Estimación: 5–8 jornadas.

1. Completar dashboard del organizador: asistencia, personas esperadas, unidades solicitadas/comprometidas/pendientes, invitados separados de regalos.
2. Completar experiencia invitado con RSVP destacado, filtros, detalle y Mis regalos.
3. Panel global: cuentas/eventos agregados, configuraciones, moderación y soporte con motivo/auditoría, salud de colas/correo y purgas pendientes; sin vínculos reservante-regalo por defecto.
4. Procedimientos de acceso/corrección/supresión de datos, retención de logs/backups y documentación de proveedores.
5. E2E a 320/375/390/768/1024/1440px, teclado, foco, contraste y reducción de movimiento; objetivo WCAG 2.2 AA. Revisar iOS/Safari, Android/Chrome y correo móvil/Outlook/Gmail.
6. Medir p95 de lectura con carga del piloto; optimizar índices, paginación y miniaturas según evidencia.
7. CI para composer validate, Pint, pruebas, build y auditorías; checklist de release, restauración ensayada, observabilidad y piloto con pocos eventos autorizados.

Entrega: MVP validado contra CA-01 a CA-17, CA-19 y CA-20, sin datos reales de pruebas.

### F8. Monetización posterior (fuera del MVP)

Dependencia: piloto validado y decisión comercial. Estimación por definir con proveedor.

Sección de aportes, checkout externo sin almacenar tarjetas, webhook autenticado/idempotente y beneficio `ads_disabled` para todo el evento. La redirección del navegador no confirma el pago. Publicidad discreta fuera de OTP/RSVP/reservas, sin segmentación por datos sensibles. Validar operación comercial antes de habilitar. Aceptación CA-18.

## 5. Estimación y criterios de entrega

F1–F7: 35–52 jornadas de desarrollo netas para una persona, más primera infraestructura, revisiones de producto y contingencias. Es una estimación inicial, no un compromiso de calendario; ajustar tras cada fase. Trabajar en incrementos verticales que incluyan backend, interfaz y prueba del flujo.

Cada incremento termina con validaciones/policies, pruebas del comportamiento y errores relevantes, README actualizado, migraciones/índices, datos sintéticos y revisión de privacidad de payloads. Ningún RF se marca completo solo por tener una pantalla.

Release MVP: todos los casos aplicables pasan en QA con replica set; no sobreasignación concurrente; aislamiento entre eventos; borrado/correo recuperables; build reproducible desde locks; revisión responsive; sin secretos versionados. Planificar actualización de Laravel antes de producción real por el riesgo de soporte ya registrado en el contexto, manteniendo el stack solicitado en esta instancia.

## 6. Decisiones pendientes

- Política de borrado/avisos para cancelación anticipada y efecto de revocación sobre reservas existentes.
- Validar bloqueo de cambios de RSVP/reservas durante grace period.
- Confirmar 72h de retención de outbox, retención de auditorías y backups.
- Definir límites de archivos, tamaños de grupos/cupos y valores de recordatorios.
- Definir dominios, infraestructura productiva, proveedor de correo, secretos y responsables de despliegue.
- Nombre/marca, etiquetas de prioridad y modelo comercial de aportes.

## 7. Referencias de compatibilidad

- https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/upgrade/
- https://www.mongodb.com/docs/drivers/compatibility/?driver-language=php&php-driver-framework=laravel
- https://laravel.com/docs/11.x/mongodb
- https://inertiajs.com/

Composer resuelve y fija versiones que admiten Laravel 11; no seleccionar automáticamente la última rama MongoDB si requiere Laravel 12/13. Los lockfiles son el registro de versiones efectivamente instaladas.
