# F1 — Acceso, cuentas y autorización

Estado: implementado y validado para desarrollo local. Fecha: 22/12/2026, America/Santiago. Alcance: F1 del plan; RF-01 y bases de aislamiento/privacidad de RF-06. No acredita todavía el cumplimiento completo de RF-06 para regalos o reservas.

## Funcionalidad entregada

- Registro con nombre, correo y contraseña; correo normalizado y único. Roles/estado/verificación no se aceptan del cliente. Registro duplicado devuelve la misma respuesta genérica y no modifica la cuenta existente.
- Login/logout con sesiones Laravel, rotación del identificador y acceso restringido hasta verificar correo. Errores genéricos para cuentas desconocidas, credenciales incorrectas o cuentas suspendidas.
- Verificación por enlace firmado con vencimiento y reenvío controlado. El enlace exige estar autenticado en la cuenta correspondiente.
- Recuperación con broker nativo Laravel y repositorio de tokens en cache/Redis, sin tablas SQL. Enlace de un uso; reset revoca sesiones previas y desafíos MFA pendientes mediante versión de sesión.
- Revocación de todas las sesiones propias con contraseña actual, control de cuenta suspendida en cada solicitud y expiración absoluta, además de la inactividad configurada en Laravel.
- MFA mediante componentes de Laravel Fortify y su proveedor TOTP, con QR generado localmente, confirmación de configuración, códigos de recuperación de un uso y regeneración protegida con contraseña. No se implementa un algoritmo TOTP propio ni se envía el QR a un proveedor externo.
- MFA obligatorio para administración. Una cuenta administrativa sin MFA confirmado solo puede usar funciones normales y configurar su seguridad; no accede a rutas administrativas.
- Invitación mediante token opaco almacenado como digest; código enviado únicamente al contacto previamente invitado y vinculado a una cuenta con ese correo verificado. Código almacenado con Laravel Hash, nunca en texto plano. Tras consumirlo se elimina el hash/caducidad y se crea una membresía única en transacción MongoDB.
- Revocación de invitación/membresía y aislamiento por evento. El organizador conserva acceso solo a sus eventos y el administrador no obtiene acceso privado automático.
- Acceso excepcional administrativo mediante POST con motivo, MFA y registro durable en audit_logs antes de responder. La respuesta contiene una proyección mínima, sin documentos completos ni relaciones de regalos.
- Portales anónimos genéricos; ninguna fecha, ubicación, nombre o imagen privada del evento se carga antes de autorizar.
- Pantallas Vue de registro, login, recuperación, verificación, desafío MFA, seguridad, portal privado y cuenta. Errores genéricos accesibles para acceso denegado, caducidad y límite de intentos.

## Integración con las etapas siguientes

F1 crea las colecciones mínimas `events`, `memberships`, `invitations` y `audit_logs` para probar autorización real. F2 extenderá events e implementará su CRUD; F3 incorporará la interfaz del organizador para invitar, actualizar contactos y gestionar RSVP. Hoy `InvitationService::createForEvent` y `revoke` son contratos internos, sin un formulario público de administración de invitaciones.

La pantalla privada del evento es intencionalmente mínima y muestra solo su título tras autorizar. Los paneles completos pertenecen a F7. No se implementaron reservas, imágenes, recordatorios ni purga en esta fase.

La verificación y revocación de invitaciones modifican `events.access_version` dentro de la transacción, para serializarse con otros cambios sobre el evento. F2/F6 deben respetar ese documento/versionado al reprogramar o cerrar eventos. La transacción admite reintentos acotados; las claves únicas y el estado accepted evitan aceptar el mismo código dos veces. Una membresía revocada no se reactiva al reutilizar una invitación antigua; F3 debe definir una reactivación explícita.

## Límites y decisiones

| Control | Valor inicial |
|---|---|
| Contraseña nueva | 12–128 caracteres; mayúsculas, minúsculas y números; confirmación |
| Registro/login/recuperación | 5 solicitudes/minuto por correo normalizado+IP, 40/hora por IP |
| Desafíos/verificación/acciones de seguridad | 5/minuto por cuenta+IP, 30/hora por cuenta, 100/hora por IP |
| Desafío MFA previo al login | 5 minutos; versión de sesión vinculada; el límite sobrevive a reiniciar login |
| Configuración MFA pendiente | 5 minutos después de confirmar contraseña |
| OTP de invitación | 6 dígitos, 10 minutos, 5 intentos por emisión y 5 emisiones/hora por invitación |
| Verificación de correo | 60 minutos |
| Recuperación de contraseña | 60 minutos, throttle nativo de 60 segundos |
| Sesión | Inactividad según SESSION_LIFETIME (120 minutos en plantillas), máximo absoluto de 8 horas |

No hay login persistente mediante remember-me ni un endpoint para desactivar MFA. Los códigos de recuperación se entregan al confirmar/regenerar y el servidor no vuelve a entregarlos en un GET posterior. No se promete impedir que el propio usuario los copie o capture.

Los correos transaccionales están en cola y sus jobs implementan cifrado de payload. La URL base de correo se fija desde APP_URL, sin tomarla de un Host arbitrario. Passwords/códigos/tokens no se guardan como old input. Respuestas privadas usan no-store e historial Inertia cifrado. El log de acceso Nginx omite URI/query/referer; PHP no incluye argumentos en excepciones. Los errores de aplicación siguen registrándose en el canal Laravel; Nginx limita errores a nivel crítico para evitar repetir URLs sensibles en mensajes FastCGI.

## Aprovisionamiento administrativo

No existe un administrador con contraseña predeterminada. Crear una cuenta normal, verificar su correo y ejecutar desde una consola de confianza:

```powershell
docker compose --env-file environments/dev.env exec -T app php artisan account:make-admin correo@example.test
```

El comando exige cuenta activa/verificada, registra la asignación y revoca sesiones existentes. Después se debe iniciar sesión y configurar/confirmar MFA en Seguridad de mi cuenta. El comando no confirma MFA ni permite saltarlo. No utilizar una cuenta real en pruebas.

El seeder sintético solo se permite en local/testing, es idempotente y crea `demo@example.test` sin verificar con contraseña aleatoria no mostrada. Las factories de pruebas son independientes de las cuentas reales.

## Validación efectuada

Resultado de cierre: **33 pruebas aprobadas, 361 aserciones**, Pint en 53 archivos y build Vite correcto. Las comprobaciones siguientes se efectuaron sobre datos sintéticos.

- Pruebas de integración sobre `babyshower_testing`, con migraciones/índices reales y limpieza limitada a esa base.
- Registro normalizado y duplicado, contraseña, rechazo de campos privilegiados y de operadores/arrays como correo o contraseña; las acciones sensibles validan el tipo antes de comprobar el hash.
- Login genérico, throttle, verificación firmada/expirada/de otra cuenta, recuperación de un uso/expirada, suspensión, logout y revocación/expiración de sesiones.
- CA-01: enlace anónimo solo muestra portal genérico sin metadatos privados.
- CA-02: enlace reenviado y código de otra invitación no autorizan; el destino del correo no se puede cambiar desde el formulario.
- CA-03: cambiar el ID o slug de evento no concede acceso; membresía local no habilita administración.
- CA-20: OTP/MFA vencidos, inválidos o reutilizados y exceso de intentos se rechazan; códigos no se reflashean al cliente.
- MFA: configuración y confirmación, TOTP válido/reutilizado, recuperación de un uso, regeneración, pendientes revocados al reset y límite conservado al repetir login.
- Soporte: sin motivo suficiente no se responde con información privada; acceso válido genera registro de auditoría.
- Navegador real: registro visible a 375 px; login con cuenta sintética, dashboard, seguridad a 320 px sin overflow horizontal, logout e historial sin recuperar datos privados. Sin errores en la consola durante ese flujo. Cuenta sintética eliminada después.
- Worker real: verificación de correo, recuperación y código de invitación llegaron a Mailpit; enlaces comprobaron la base localhost configurada. No se enviaron correos reales ni se cambiaron credenciales de usuarios reales.
- Build Vite, Pint, Composer, healthchecks, MongoDB, Redis y smoke de infraestructura. `scripts/verify.ps1 -Environment dev` es la validación reproducible de cierre.

## Dependencias y excepción de seguridad

Fortify 1.42.0 fue la versión resuelta compatible con el stack requerido; se versionó el lockfile y no se publicaron sus migraciones relacionales ni sus rutas automáticas. Solo se usan componentes MFA con controladores propios.

La instalación necesitó de nuevo `--no-blocking` para resolver dependencias dentro del stack Laravel 11 solicitado. No se desactivó la auditoría global. El reporte actualizado registra **46 avisos en tres paquetes**: Laravel (35), MongoDB Laravel (9) y Fortify (2). Los dos avisos de Fortify se refieren a sus rutas de login/throttle; esas rutas están desactivadas y los controladores propios normalizan el correo, aplican timebox y límites por cuenta/IP. Esto no equivale a una auditoría aprobada ni sustituye actualizar el stack antes de producción real.

Consultar [dependency-audit.json](dependency-audit.json). No se habilitó un despliegue externo ni se incorporaron datos reales.

## Entornos y publicación

Esta etapa se publica exclusivamente en dev. QA y main permanecen en sus commits de F0 dentro de worktrees separados en el directorio hermano `BabyShower-environments`, con los mismos volúmenes/claves privados que ya tenían. Sus páginas siguen respondiendo HTTP 200. No se promovió F1 a esas ramas.

Al finalizar cada etapa: revisar, validar, corregir, actualizar documentación/memoria y hacer commit/push a dev. Promover a qa/main solo si el usuario lo solicita.
