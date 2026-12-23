# Validación inicial — 22/12/2026 (America/Santiago)

## Resultado observado

Se levantaron las tres pilas locales: `babyshower-dev`, `babyshower-qa` y `babyshower-main`. Cada pila contiene PHP-FPM, Nginx, MongoDB replica set, Redis, Mailpit, worker y scheduler en ejecución. `mongo-init` completa con código 0 y no es un servicio permanente. Node se ejecuta como herramienta efímera para instalar/compilar.

| Comprobación | Resultado |
|---|---|
| Docker Desktop Linux y Compose | Motor iniciado correctamente; Compose válido |
| Imagen PHP y extensiones | PHP 8.3.38; MongoDB 1.21.5 y Redis 6.2.0 |
| Composer | Lock reproducible; `composer validate --strict` aprobado |
| Frontend | `npm ci` y `npm run build` completados en los tres perfiles |
| Laravel | 11.57.2; MongoDB Laravel 5.8.2; Inertia Laravel 2.0.28 |
| Migraciones | Colección users e índice único de email aplicados en los tres entornos |
| Pruebas | 4 aprobadas, 19 aserciones: base, portada Inertia, commit/rollback MongoDB, Redis |
| Pint | 29 archivos aprobados al completar los puntos 1–3 |
| Worker real | Trabajo sintético procesado por Redis/worker en dev y qa |
| Correo | Mensaje sintético recibido en Mailpit; no se envió correo real |
| Scheduler | Proceso activo y consultas periódicas; sin comandos de dominio programados todavía |
| Separación | APP_KEY distintas, base/cookie/prefijos y volúmenes separados por entorno |
| HTTP por entorno | `/` y `/up` dev/qa/main devuelven 200; props Inertia identifican el perfil correcto |
| Secretos | `.env` y archivos efectivos de entorno excluidos por Git; solo se publican plantillas |
| Auditoría npm inicial | 0 vulnerabilidades |
| Auditoría Composer inicial | 44 avisos en Laravel e integración MongoDB; NO aprobada |

## Acceso local

| Entorno | APP_ENV | Página | Correo de pruebas |
|---|---|---|---|
| dev | local | http://localhost:8080 | http://localhost:8025 |
| qa | qa | http://localhost:8081 | http://localhost:8026 |
| main | production | http://localhost:8082 | http://localhost:8027 |

Los perfiles qa/main tienen debug desactivado. `main` simula configuración de producción, pero permanece local y usa correo de pruebas. No existe despliegue en un servidor externo.

## Incidencias resueltas y límites

- El motor Docker estaba detenido: se inició Docker Desktop.
- Las migraciones SQL del esqueleto fueron reemplazadas por MongoDB; Redis cubre sesiones/cache/colas.
- Las variables de proceso Docker prevalecían sobre las variables simples de PHPUnit: se fijaron también variables `server` para asegurar base `babyshower_testing` y transportes de pruebas aislados. El test aborta antes de escribir si detecta otra base.
- Composer bloqueó la resolución por avisos del stack exigido. Se utilizó `--no-blocking` solo durante la resolución inicial para mantener Laravel 11, sin desactivar auditorías en configuración. El detalle está en `dependency-audit.json`. La actualización/revisión del stack es un requisito previo a producción con datos reales.
- Las pruebas verifican la infraestructura; no validan aún RF-01 a RF-09. No se han implementado autenticación funcional, invitaciones, RSVP, catálogo, reservas, purga ni agradecimientos.
- Las tres pilas comparten checkout/assets, con bootstrap/cache e imágenes etiquetadas separados por entorno. La separación de versiones simultáneas requiere clones/worktrees; un despliegue real requiere imágenes inmutables y secretos externos.
- Se configuraron protecciones main/qa y GitHub Environments dev/qa/main. Foundation CI verifica infraestructura y promoción; no despliega automáticamente a servidores externos.

## Cierre de los puntos 1–3

- Diagnóstico documentado y F0 completada para desarrollo local.
- `scripts/start.ps1` repetido en dev/qa/main sin cambiar claves ni eliminar datos: migraciones sin pendientes y replica set existente recuperado.
- `scripts/verify.ps1` aprobado en los tres perfiles: 4 pruebas/19 aserciones por perfil, Pint, Composer, build, `/` y `/up`.
- 10 comprobaciones de configuración efectiva por perfil y healthchecks activos para todos los procesos permanentes.
- Reglas de promoción comprobadas con escenarios dev→qa, qa→main, feature→dev, hotfix→main y main→qa aceptados; feature→main rechazado.
- API GitHub confirmó PR/checks requeridos, administradores incluidos y prohibición de force-push/borrado en qa/main. Confirmó entornos y variables por rama.
- Configuración reproducible en `.github/branch-protection.json` y `scripts/github-governance.py`; pipeline versionado en `.github/workflows/ci.yml`. Consultar las ejecuciones y PR de GitHub para la evidencia remota actual.

## Reproducción

Usar `scripts/start.ps1` y los comandos del README. La prueba de transacción crea y elimina solo una colección sintética con nombre aleatorio dentro de `babyshower_testing`; no toca datos de eventos. No ejecutar pruebas de purga con información real.
