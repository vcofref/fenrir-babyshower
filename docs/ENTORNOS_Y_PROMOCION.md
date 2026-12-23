# Entornos y promoción

Entrega de los puntos 1–3 del plan. Alcance: infraestructura local reproducible y control de integración en GitHub. El backlog funcional F1–F8 conserva su alcance original.

## Entornos locales

| Perfil | Rama | APP_ENV | DEPLOY_ENV | Web | Mailpit |
|---|---|---|---|---|---|
| Desarrollo | dev | local | dev | localhost:8080 | localhost:8025 |
| Calidad | qa | qa | qa | localhost:8081 | localhost:8026 |
| Producción simulada | main | production | main | localhost:8082 | localhost:8027 |

Los archivos efectivos `environments/*.env` son privados y parten de plantillas versionadas. Nunca copiar una APP_KEY entre entornos. `scripts/check-environment.php` comprueba el perfil, debug, presencia de clave, MongoDB, nombres de base/cookie, prefijos Redis, cache, colas y Mailpit sin imprimir secretos. Se ejecuta al arrancar y al verificar.

Cada perfil tiene red y volúmenes propios: MongoDB, Redis, vendor, node_modules, storage y bootstrap_cache. PHP se etiqueta `babyshower-php:dev`, `:qa` o `:main`. Web, app, MongoDB, Redis, worker, scheduler y Mailpit tienen controles de salud; el inicializador de replica set termina con código 0.

El checkout y `public/build` siguen compartidos entre perfiles locales. Para ejecutar revisiones distintas simultáneamente se requieren clones/worktrees separados. El aislamiento de datos no equivale a aislamiento de código.

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start.ps1 -Environment dev
powershell -ExecutionPolicy Bypass -File scripts/verify.ps1 -Environment dev
```

Repetir con qa/main. La verificación ejecuta validación de entorno, Composer, Pint, PHPUnit con MongoDB real, build y HTTP. En dev/qa también comprueba worker y SMTP contra Mailpit. El smoke no se ejecuta en main por su guardia de entorno; main se valida con los demás controles y salud de procesos.

## Trabajo y promoción

1. Actualizar dev y crear una rama de trabajo:

   ```powershell
   git switch dev
   git pull --ff-only
   git switch -c feature/nombre-del-cambio
   ```

2. Implementar y verificar en dev. Crear commits y publicar la rama de trabajo. Abrir PR hacia dev con descripción y evidencia; usar la plantilla del repositorio.
3. Con dev validado, abrir PR **dev → qa**. Los checks requeridos `foundation` y `promotion` deben aprobarse. Actualizar la rama si se retrasa respecto a qa.
4. Verificar en el perfil qa y revisar el alcance/casos aplicables. Abrir PR **qa → main**, sin saltar desde feature/dev a main.
5. Integrar mediante merge commit, conservando dev/qa/main. Un merge promueve código; no despliega a servidores externos.

Accesos rápidos: [dev → qa](https://github.com/vcofref/fenrir-babyshower/compare/qa...dev?expand=1) y [qa → main](https://github.com/vcofref/fenrir-babyshower/compare/main...qa?expand=1).

Hotfix: crear `hotfix/*` desde main, abrir PR a main y reintegrar main a qa/dev por PR. `promotion` permite qa/hotfix/* hacia main y dev/main hacia qa, siempre desde el mismo repositorio. El resto de contribuciones entra por dev.

No usar force-push sobre ramas de entorno. Para revertir una entrega, crear un cambio con `git revert` y promoverlo por PR; no reescribir historia ni borrar datos para simular un rollback. Si un merge conlleva migraciones, revisar su compatibilidad antes de revertir código.

## CI y reglas remotas

Workflow: [Foundation CI](https://github.com/vcofref/fenrir-babyshower/actions/workflows/ci.yml), definido en `.github/workflows/ci.yml`.

- Se ejecuta en push/PR de dev, qa y main; también puede lanzarse manualmente.
- `foundation`: construye Docker, instala locks, genera clave efímera, migra MongoDB y ejecuta `scripts/verify.ps1` contra el sandbox del runner.
- `promotion`: valida rama de origen/destino del PR y rechaza promociones fuera del flujo.
- La auditoría Composer se adjunta como artefacto. Su fallo se publica como advertencia y resumen **NOT APPROVED**, por la excepción del stack Laravel 11 ya solicitada. La aprobación de infraestructura no autoriza una entrega productiva.
- Permisos de workflow limitados a lectura; acciones externas fijadas por SHA. No usa secretos productivos ni correos reales.
- Los recursos del runner se detienen incluso si falla la ejecución.

Protecciones para main/qa: PR obligatorio, `foundation` y `promotion` requeridos y asociados a GitHub Actions, rama actualizada, conversaciones resueltas, force-push/borrado prohibidos y administradores incluidos. Aprobaciones externas mínimas: 0 para permitir trabajar al mantenedor único; elevar al incorporar revisores.

GitHub Environments dev/qa/main se reservan para sus ramas homónimas, con variables APP_ENV/DEPLOY_ENV y sin secretos productivos. El CI de infraestructura no crea despliegues de la aplicación. La rama predeterminada continúa siendo main.

La política se guarda en `.github/branch-protection.json`. `python scripts/github-governance.py` verifica protecciones, entornos y variables mediante la API usando el gestor de credenciales Git existente; `--apply` aplica esa configuración. La herramienta nunca imprime ni escribe credenciales y rechaza un origin distinto al repositorio esperado.

## Fuera de esta instancia

No hay despliegue automático a Internet, proveedor de correo real, checkout de pagos ni funciones RF implementadas. La habilitación productiva requiere definir servidores/dominios, resolver la auditoría del stack, TLS, secretos externos, autenticación de bases, almacenamiento privado y backups restaurables. El archivo `main.env.example` es una simulación local explícita.

Referencias de la configuración: [protección de ramas](https://docs.github.com/en/rest/branches/branch-protection) y [checks requeridos](https://docs.github.com/en/pull-requests/how-tos/merge-and-close-pull-requests/troubleshooting-required-status-checks).
