# Memoria del proyecto — Fenrir Baby Shower

Última actualización: 22/12/2026, zona America/Santiago.

Este archivo resume el contexto y las decisiones para retomar el trabajo. No reemplaza los requisitos ni acredita el estado actual de servicios externos: verificar Git y Docker al iniciar una nueva sesión. Actualizarlo cuando cambien decisiones, alcance o avances relevantes; nunca guardar secretos o datos de participantes aquí.

## Acuerdo de trabajo

Al terminar cada etapa, revisar cambios, validar los flujos y pruebas relevantes, corregir fallos, actualizar documentación/memoria y publicar commits en **dev**. Promocionar a qa/main únicamente cuando el usuario lo solicite. Esta instrucción posterior reemplaza cualquier interpretación de promoción automática al cerrar una fase.

## Documentos de referencia

- [Contexto funcional y técnico](CONTEXTO_PROYECTO_BABY_SHOWER.md): fuente de requisitos RF-01 a RF-09 y casos de aceptación CA-01 a CA-20.
- [Plan de trabajo](PLAN_DE_TRABAJO.md): diagnóstico de la base, funciones propuestas, fases, dependencias, estimaciones y criterios de entrega.
- [Validación inicial](VALIDACION_INICIAL.md): comprobaciones efectivamente realizadas durante la preparación de infraestructura.
- [Entornos y promoción](ENTORNOS_Y_PROMOCION.md): operación, reglas de ramas, CI y hotfix.
- [Entrega F1](F1_ACCESO_Y_VALIDACION.md): cuentas, sesiones, verificación, invitaciones, MFA y validación.
- [README](../README.md): instalación y operación local.
- [Auditoría inicial de dependencias](dependency-audit.json): resultado histórico, no sustituye una auditoría nueva.

## Objetivo y reglas esenciales

Webapp para organizar baby showers privados, gestionar invitaciones/RSVP y coordinar regalos por cantidad. La plataforma no vende ni despacha productos.

- Acceso a eventos solo mediante cuenta autenticada y membresía validada. Un enlace reenviado no concede acceso por sí solo.
- Administrador global; organizador e invitado son relaciones por evento. Una cuenta puede desempeñar roles diferentes en distintos eventos.
- Confirmar asistencia no obliga a reservar ni comprar regalos.
- El invitado administra únicamente sus propias reservas. Organizador y demás invitados solo conocen disponibilidad agregada, sin relación entre persona y regalo.
- Nunca comprometer más unidades que las solicitadas, incluso ante concurrencia. Recibir unidades no libera disponibilidad.
- Eliminar automáticamente los datos del evento a los 10 días calendario de su fecha/hora local; bloquear acceso desde el vencimiento aunque la purga esté pendiente.
- Tras verificar la purga, intentar agradecimientos individuales al organizador y a invitados verificados, confirmados y participantes. No exigir reserva de regalo.
- Conservar cuentas globales y datos de otros eventos. Usar outbox mínimo y cierre recuperable; un fallo de correo no debe retener todo el evento.
- Aportes/publicidad corresponden a una etapa posterior; no implementar marketplace ni pagos en el MVP.

## Decisiones técnicas vigentes

- Mantener Laravel 11 y PHP 8.3 según el contexto solicitado. No sustituir el stack sin autorización.
- Monolito Laravel MVC con Vue 3, Composition API, Inertia, Vite y Tailwind; sin app híbrida ni frontend/API pública separados.
- MongoDB es la base del dominio mediante integración oficial; replica set requerido para transacciones. No incorporar MySQL como dependencia implícita.
- Redis para sesiones, cache y colas. Archivos privados mediante Laravel Storage.
- Laravel Mail, jobs y Scheduler para procesos asíncronos. Mailpit captura el correo local sin destinatarios reales.
- Las reglas de permisos, inventario y eliminación deben ejecutarse en backend, no solo en Vue.
- Versionar lockfiles y plantillas sin secretos; excluir `.env`, archivos efectivos de entornos, vendor y node_modules.

## Estado implementado

Se recibió un esqueleto Laravel sin Git, Docker, Vue/Inertia ni dominio funcional. Se completó la fundación técnica F0:

- Dockerfile PHP-FPM con Composer y extensiones MongoDB/Redis/GD/Intl/ZIP.
- Compose con Nginx, PHP, MongoDB 7 replica set `rs0`, inicializador, Redis persistente, Mailpit, worker y scheduler.
- Node 22 como herramienta efímera para instalar y compilar assets.
- Vue/Inertia integrado y portada provisional que identifica dev/qa.
- Modelo base User adaptado a MongoDB y migración de users con índice único de email; migraciones SQL del esqueleto reemplazadas.
- Configuración por entorno y script `scripts/start.ps1`, con generación de APP_KEY privada y aplicación de migraciones.
- Documentación del plan, operación y validación.
- Puntos 1–3 del plan completados en su alcance local: validación reproducible de los tres perfiles, imágenes PHP y bootstrap/cache separados, controles de salud y comprobación de configuración efectiva.
- Foundation CI para build/pruebas/infraestructura y validación de promociones; auditoría de dependencias visible como excepción, sin habilitar producción.
- main/qa protegidas con PR, checks requeridos, rama actualizada, conversaciones resueltas y bloqueo de force-push/borrado, incluyendo administradores. GitHub Environments dev/qa/main restringidos a sus ramas con variables de perfil.

Versiones registradas en la validación: Laravel 11.57.2, PHP del contenedor 8.3.38, MongoDB Laravel 5.8.2 e Inertia Laravel 2.0.28. Consultar los lockfiles para versiones exactas de dependencias.

F1 está implementada en dev: registro y correo normalizado, verificación firmada, recuperación con broker/cache Redis, login/logout, revocación/versionado de sesiones, MFA Fortify, membresías, acceso privado por Policy e invitación con OTP de un uso. Soporte administrativo requiere MFA, motivo y auditoría. No hay administrador por defecto; `account:make-admin` exige una cuenta verificada y obliga a enrolar MFA antes de administrar.

F1 incluye modelos/colecciones mínimos de eventos e invitaciones para probar acceso. No están implementados el CRUD de eventos (F2), la interfaz de invitaciones/RSVP (F3), regalos, reservas, paneles completos, purga ni agradecimientos. El scheduler todavía no tiene tareas de cierre del dominio.

## Repositorio y entornos

Repositorio: https://github.com/vcofref/fenrir-babyshower.git

Se publicaron `main`, `qa` y `dev` desde el commit inicial `1f07db3a905252300620c66c224d1ee59241c1a5`. Esta memoria se incorpora en la entrega que completa los puntos 1–3. Consultar Git/GitHub para commits y PR posteriores, sin asumir que las ramas mantienen el mismo SHA después de promociones mediante merge commit.

Flujo acordado: `feature/* → dev → qa → main`. CI exige qa/hotfix/* hacia main y dev/main hacia qa, desde el mismo repositorio. Las aprobaciones externas mínimas son 0 por existir un único mantenedor, pero el PR y los checks son obligatorios. La configuración remota puede verificarse con `python scripts/github-governance.py`; `--apply` aplica la política versionada. No existe despliegue externo automático.

| Rama/perfil | APP_ENV | Archivo privado | Web local | Mailpit |
|---|---|---|---|---|
| dev | local | environments/dev.env | http://localhost:8080 | http://localhost:8025 |
| qa | qa | environments/qa.env | http://localhost:8081 | http://localhost:8026 |
| main | production | environments/main.env | http://localhost:8082 | http://localhost:8027 |

`DEPLOY_ENV` identifica dev/qa/main. Cada proyecto Compose tiene volúmenes, base, prefijos Redis, cookie y APP_KEY independientes; qa/main desactivan debug. Seleccionar entorno explícitamente con `--env-file`: cambiar de rama no cambia el entorno de un contenedor.

Las tres pilas tienen etiquetas PHP y volúmenes bootstrap/cache separados. Desde F1, QA/main usan worktrees detached en el directorio hermano `../BabyShower-environments/qa` y `../BabyShower-environments/main`, fijados en sus versiones publicadas de F0. Se conservaron sus archivos privados, claves y volúmenes; no comparten ya código/assets con dev. No promover ni cambiar esos refs sin petición del usuario.

`main` es una simulación local, con Mailpit y servicios internos sin autenticación; no equivale a una instalación productiva en Internet. MongoDB/Redis no publican puertos al host y el acceso web está limitado a loopback.

## Operación y validación

Desde la raíz, con Docker Desktop Linux activo:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start.ps1 -Environment dev
powershell -ExecutionPolicy Bypass -File scripts/verify.ps1 -Environment dev
docker compose --env-file environments/dev.env ps -a
docker compose --env-file environments/dev.env exec -T app php artisan test
docker compose --env-file environments/dev.env exec -T app vendor/bin/pint --test
docker compose --env-file environments/dev.env exec -T app composer validate --strict
docker compose --env-file environments/dev.env exec -T app php scripts/smoke.php
```

El script de arranque acepta también qa/main. `mongo-init` terminado con código 0 es normal. `docker compose ... down` conserva volúmenes; añadir `-v` elimina datos y no debe hacerse de forma incidental.

Validación al cerrar F0: 4 pruebas aprobadas y 19 aserciones por perfil; Pint aprobado en 29 archivos; build reproducible en tres perfiles; `/` y `/up` respondieron 200 en todos. Se comprobó commit/rollback MongoDB, Redis, procesamiento por worker y correo capturado en Mailpit (dev/qa). El verificador de entorno comprueba 10 condiciones por perfil. No constituye validación de los RF completos.

F1: 33 pruebas/361 aserciones sobre MongoDB real, Pint en 53 archivos y build correcto. Navegador: login/dashboard/seguridad/logout con fixture sintético, responsive 320/375 px y sin errores de consola; fixture eliminado. Worker: tres notificaciones nuevas procesadas y capturadas en Mailpit. Ver el informe F1 y el resultado reproducible de `scripts/verify.ps1` para la entrega actual.

PHPUnit fija también variables `server` porque las variables Docker prevalecían sobre variables simples de pruebas. La base de pruebas es `babyshower_testing`, con transportes aislados. La prueba de transacción comprueba el nombre antes de escribir y elimina solo su colección sintética.

## Riesgos y decisiones pendientes

- Auditoría Composer F1: 46 avisos en Laravel (35), MongoDB Laravel (9) y Fortify (2); no aprobada. Fortify 1.42.0 se resolvió con una excepción de comando `--no-blocking`, sin desactivar auditorías globalmente. Sus rutas automáticas están desactivadas; se usan componentes MFA con controladores propios. Revisar y actualizar el stack antes de producción con datos reales. Auditoría npm inicial: 0 vulnerabilidades.
- Definir política de borrado y notificación al cancelar anticipadamente, y efecto de revocación sobre reservas existentes.
- Validar bloqueo de RSVP/reservas en grace period y retención propuesta de outbox de 72 horas.
- Definir retención de auditorías/backups, límites de archivos, acompañantes/cupos y recordatorios.
- Definir infraestructura remota, dominios, TLS, secretos, autenticación de bases, proveedor de correo y restauración de backups.
- Nombre/marca comercial, etiquetas de prioridad y reglas definitivas de aportes siguen pendientes.

## Próximo trabajo

La revisión de integración alineó PHP con el límite de carga de la aplicación: upload_max_filesize=5M, post_max_size=8M y memoria 256M para recodificar imágenes limitadas a 24 MP. Requiere reconstruir la imagen dev al cambiar docker/php.ini.

Resultado consolidado F2–F7: 39 pruebas/419 aserciones, Pint 76 archivos, build y smoke aprobados. Scheduler/worker de dev reiniciados y job ProcessEvents programado cada minuto. Commits por incremento en dev; qa/main conservan F0. F8 bloqueada por la consulta de proveedor/monto/modalidad, sin respuesta todavía; nunca simular una operación confirmada para marcarla completa.

Estado más reciente: incrementos F2–F6 publicados en dev; integración F7 añade portadas/avisos/recordatorios, administración auditada, reinvitación y datos propios. Recorrido integrado básico aprobado (23 aserciones), más pruebas básicas por función. AVANCE_FASES.md consolida los pendientes históricos resueltos y las limitaciones reales. Actualizar README/plan al retomar; no asumir que los párrafos históricos F1 describen el estado completo actual.

F8 requiere respuesta del usuario a la consulta sobre proveedor y monto/modalidad y credenciales sandbox. Pagos/publicidad siguen deshabilitados. No declarar desarrollo 100% completo ni producción habilitada mientras permanezca ese bloqueo y la auditoría del stack. Operación/privacidad y restauración están documentadas en OPERACION_Y_PRIVACIDAD.md; restauración externa y piloto real no se han ensayado.

Incremento F6: comando events:lifecycle y scheduler, cierre/purga/outbox y agradecimiento posterior. Prueba básica aprobada. Revisar pendientes de notificaciones y administración en AVANCE_FASES.md antes de declarar cumplimiento integral. La autorización actual permite desarrollo continuo, no despliegue productivo con las dependencias vulnerables vigentes.

Incremento F5 implementó reservas transaccionales, liberación, recepción agregada y catálogo del invitado con filtros/Mis regalos. Prueba básica aprobada. Continuar con ciclo de cierre durable y pendientes F2–F4, sin presentar los criterios de concurrencia/carga no ensayados como comprobados.

Incremento F4: catálogo y almacenamiento privado de imágenes, con migración de gifts/reservations y controles de propietario. Se publicó con prueba básica y build; pendientes registrados en AVANCE_FASES.md. Siguiente implementación: reservas transaccionales, cierre y procesamiento durable.

Incremento F3: interfaz de invitados, invitación por correo, reenvío/revocación y RSVP con control de cupos. Pendientes de notificaciones y portadas siguen registrados en AVANCE_FASES.md. Continuar de forma autónoma según la instrucción de completar el desarrollo, con pruebas básicas y commits a dev por fase.

Nueva instrucción del usuario: avanzar todas las fases de forma continua; realizar pruebas básicas al finalizar cada fase, actualizar memoria y publicar en dev. No se autorizó promoción a qa/main. F2 incorporó CRUD/publicación/cancelación y fechas/retención, con prueba básica y build aprobados. Ver AVANCE_FASES.md para alcance y pendientes; no confundir incrementos con cumplimiento completo.

Continuar por F2: CRUD/publicación/cancelación/reprogramación de eventos sobre la colección mínima de F1, zonas horarias, retención y portada privada. Después F3 invitaciones/RSVP, F4 regalos, F5 reservas, F6 ciclo de vida y F7 paneles/QA/piloto. F8 monetización queda fuera del MVP. F2/F6 deben respetar la serialización de acceso mediante el documento/versionado del evento usada por invitaciones.

En cada incremento, implementar reglas y autorización en backend, pruebas relevantes, índices/migraciones y documentación. Usar datos sintéticos y correo fake/Mailpit; nunca probar purgas con datos reales ni registrar secretos. No marcar requisitos completos solo por disponer de una pantalla.
