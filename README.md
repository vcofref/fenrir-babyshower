# Fenrir Baby Shower

Webapp Laravel 11 / PHP 8.3 / Vue 3 / Inertia / MongoDB para organizar eventos privados. En dev están disponibles cuentas/MFA, gestión de eventos, invitaciones/RSVP, regalos con imágenes privadas, reservas, cierre con purga/outbox y administración. Validación básica y límites documentados en [avance por fases](docs/AVANCE_FASES.md). Pagos/publicidad deshabilitados hasta definir proveedor y operación comercial; no es una entrega productiva certificada.

## Arranque con Docker (Windows / PowerShell)

Requisitos: Git, Docker Desktop en modo Linux con Compose y PowerShell. No es necesario instalar PHP, Composer, Node, MongoDB o Redis en el equipo.

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start.ps1 -Environment dev
```

El script copia la plantilla si no existe, construye PHP, instala los lockfiles, genera una APP_KEY privada por entorno, compila Vue, prepara permisos/almacenamiento, inicia servicios y aplica migraciones MongoDB. Es reutilizable y conserva datos/claves. No sustituye tu `.env` previo: Compose selecciona explícitamente `environments/dev.env`.

| Entorno / rama | APP_ENV | Web local | Mailpit local |
|---|---|---|---|
| dev | local | http://localhost:8080 | http://localhost:8025 |
| qa | qa | http://localhost:8081 | http://localhost:8026 |
| main | production | http://localhost:8082 | http://localhost:8027 |

Para QA o simulación de producción local:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start.ps1 -Environment qa
powershell -ExecutionPolicy Bypass -File scripts/start.ps1 -Environment main
```

Las plantillas `environments/*.env.example` no contienen credenciales. Los archivos `*.env` efectivos se ignoran en Git. `APP_ENV` controla Laravel; `DEPLOY_ENV` identifica el entorno del producto y el nombre del proyecto Compose. `qa` y `main` desactivan debug. El código consume `config()`, evitando llamadas a `env()` fuera de configuración.

## Servicios

- `web`: Nginx, único acceso HTTP, limitado a loopback.
- `app`: PHP-FPM 8.3 con extensiones MongoDB, Redis, GD, Intl y ZIP.
- `mongo`: MongoDB 7 con replica set `rs0`; `mongo-init` inicializa o verifica el primario y termina con código 0. Su estado Exited (0) es correcto.
- `redis`: sesiones, cache y colas, con persistencia AOF.
- `worker`: `queue:work redis`, reintentos acotados; fallos en archivo privado `storage/logs/failed-jobs.json`.
- `scheduler`: `schedule:work`; aún no existen tareas de cierre de eventos porque el dominio es parte del backlog.
- `mailpit`: SMTP local capturado, sin envío a destinatarios reales.
- `node`: herramienta efímera Node 22 para npm/Vite; los assets compilados se sirven desde Nginx.

Los volúmenes de MongoDB, Redis, vendor, node_modules y storage se separan por entorno; MongoDB y Redis no publican puertos al host. El disco Laravel `local` es privado. No ejecutar `storage:link` para imágenes de eventos.

`bootstrap/cache` tiene un volumen por entorno y PHP usa etiquetas dev/qa/main separadas. Para versiones diferentes simultáneas, usar clones/worktrees separados. Desde F1, QA/main se ejecutan desde worktrees de sus refs publicados, sin compartir código ni assets con dev. Ver [operación de worktrees](docs/ENTORNOS_Y_PROMOCION.md).

## Comandos habituales

Cambiar `dev` por el entorno deseado en cada comando:

```powershell
docker compose --env-file environments/dev.env ps -a
docker compose --env-file environments/dev.env logs --tail=100 app worker scheduler
docker compose --env-file environments/dev.env exec -T app php artisan test
docker compose --env-file environments/dev.env exec -T app vendor/bin/pint --test
docker compose --env-file environments/dev.env exec -T app composer validate --strict
docker compose --env-file environments/dev.env exec -T app php scripts/smoke.php
docker compose --env-file environments/dev.env run --rm --no-deps node npm run build
docker compose --env-file environments/dev.env exec -T app php artisan migrate --force
docker compose --env-file environments/dev.env down
```

Validación completa reproducible: `powershell -ExecutionPolicy Bypass -File scripts/verify.ps1 -Environment dev` (también qa/main). El arranque y la verificación comprueban que la configuración efectiva corresponde al perfil seleccionado, sin imprimir claves.

`down` conserva volúmenes. No añadir `-v` salvo que se busque eliminar explícitamente los datos locales. Después de editar variables, recrear servicios con `up -d --force-recreate`. Después de cambiar clases de jobs, reiniciar worker/scheduler.

Las pruebas se aíslan en `babyshower_testing`; comprueban cuentas, verificación, sesiones, MFA, invitaciones y aislamiento, además de HTTP/Inertia, Redis y commit/rollback MongoDB. El smoke procesa un trabajo por el worker real y envía solo a Mailpit en local/qa. `/up` es salud de Laravel; no reemplaza supervisar dependencias. Las migraciones crean users, events, memberships, invitations y audit_logs con índices. No hay seeders de eventos; el seeder de cuenta sintética solo se permite en local/testing.

## Cuentas y acceso (F1)

Registro en `/register`, login en `/login`, verificación por correo y recuperación en `/forgot-password`. El correo local se captura en Mailpit; no se envía a destinatarios reales. La página `/account/security` permite configurar MFA y revocar todas las sesiones. No hay credenciales predeterminadas de administrador; el aprovisionamiento se hace por consola sobre una cuenta ya verificada, según [la guía F1](docs/F1_ACCESO_Y_VALIDACION.md).

Desde Mi cuenta se crean eventos; al publicarlos se habilita la gestión de invitados. El organizador administra fichas y cantidades sin conocer reservantes. Invitados verificados confirman asistencia y reservan unidades de manera independiente. La recepción se registra agregada y no libera disponibilidad. Tras la celebración solo se permite consulta/recepción hasta vencer el plazo; cancelación revoca acceso y programa purga inmediata. No usar eventos reales ni correo real en pruebas.

Scheduler encola `ProcessEvents` cada minuto y el worker procesa recordatorios, purga y outbox. `php artisan events:lifecycle` permite ejecución manual en el entorno seleccionado. Reiniciar worker/scheduler al actualizar código. Administración muestra último mantenimiento y entregas inciertas; sus reintentos requieren motivo y aceptación de posible duplicación. Ver [operación/privacidad](docs/OPERACION_Y_PRIVACIDAD.md).

## Git y entornos

Repositorio: https://github.com/vcofref/fenrir-babyshower

`feature/* -> dev -> qa -> main`, mediante pull requests. Al terminar cada etapa se revisa, valida y publica en dev; las promociones a qa/main requieren una solicitud del usuario. La creación de una rama no despliega servicios ni modifica automáticamente secretos. Los entornos se seleccionan mediante `--env-file`. main/qa están protegidas con PR y checks `foundation`/`promotion`, sin force-push ni borrado; las reglas incluyen al administrador. GitHub Environments dev/qa/main están asociados a sus ramas, sin secretos productivos.

El workflow Foundation CI verifica infraestructura Docker, pruebas, build y promociones. La auditoría Composer se publica con advertencia explícita por la excepción existente de Laravel 11 y no aprueba producción. Ver [procedimiento de promoción](docs/ENTORNOS_Y_PROMOCION.md). Para verificar configuración remota: `python scripts/github-governance.py`; `--apply` aplica la política versionada con la autenticación existente del gestor de credenciales Git. Python solo es necesario para esta herramienta administrativa, no para ejecutar la aplicación.

## Dependencias y límite de producción

Se mantuvo Laravel 11 según el contexto solicitado. Composer resolvió Laravel 11.57.2, MongoDB Laravel 5.8.2 e Inertia Laravel 2.0.28; ambos lockfiles se versionan. La primera resolución requirió `composer update -W --no-blocking` por avisos de seguridad del stack obligatorio. La excepción fue solo para ese comando; no hay desactivación global ni lista silenciosa de avisos ignorados. `composer install` reproduce el lockfile.

La auditoría F1 registra 46 avisos en tres paquetes (Laravel, MongoDB Laravel y Fortify): ver [reporte](docs/dependency-audit.json). La instalación de Fortify requirió de nuevo una excepción `--no-blocking` de comando para mantener el stack; sus rutas automáticas no están habilitadas. `composer audit` devuelve error mientras existan estos avisos; no debe presentarse como aprobado. npm audit no detectó vulnerabilidades en la instalación inicial. Se requiere revisar/actualizar el stack antes de producción real.

`main` es una simulación local con Mailpit y servicios internos sin autenticación, no una instalación productiva. El paso a Internet requiere TLS, dominios, secretos externos, autenticación de bases, imágenes de aplicación inmutables, backups/restore, proveedor transaccional, controles operativos y validación funcional/privacidad. No publicar este Compose directamente.

## Documentación

- [Contexto y requisitos](docs/CONTEXTO_PROYECTO_BABY_SHOWER.md)
- [Plan detallado y criterios por fase](docs/PLAN_DE_TRABAJO.md)
- [Validación de la primera instancia](docs/VALIDACION_INICIAL.md)
- [Entornos y promoción](docs/ENTORNOS_Y_PROMOCION.md)
- [Memoria del proyecto](docs/MEMORY.md)
- [F1: acceso y validación](docs/F1_ACCESO_Y_VALIDACION.md)
- [Avance F2–F8](docs/AVANCE_FASES.md)
- [Operación y privacidad](docs/OPERACION_Y_PRIVACIDAD.md)
