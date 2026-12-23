# Operación y privacidad — entrega local

No usar datos reales hasta resolver la auditoría y validar infraestructura/avisos definitivos.

## Ciclo y soporte

`events:lifecycle` permite procesar manualmente en el entorno seleccionado. Scheduler encola `ProcessEvents` cada minuto; el worker ejecuta con exclusión mutua, reintentos y outbox durable. Revisar último mantenimiento y correos inciertos en administración. Un reintento incierto exige MFA, motivo y aceptar posible duplicación. Los fallos de conexión previos al envío se reintentan con espera creciente. Un fallo ambiguo no se reenvía automáticamente.

El evento vence diez días calendario locales después de celebrarse. La cancelación lo hace inaccesible y programa purga inmediata sin agradecimiento de celebración. Invitaciones, membresías, regalos, reservas e imágenes privadas —incluidos archivos reemplazados— se purgan. Se conservan cuentas globales. Outbox cifrado: máximo 72 horas desde preparación; cierre técnico: siete días; son defaults del piloto y necesitan aprobación de política final. Motivos privados de soporte se suprimen al purgar el evento. No se conservan relaciones regalo/invitado en pantallas organizadoras o administrativas.

## Solicitudes sobre datos

El operador debe verificar control de la cuenta antes de atender acceso, corrección o supresión. Exportar únicamente datos propios y nunca reservas de terceros. Corregir el correo requiere nueva verificación y revisar invitaciones; no modificar contactos verificados por simple enlace. Las cuentas compartidas por varios eventos no se eliminan al purgar uno de ellos. Registrar la actuación sin copiar documentos privados al log. Contacto y responsable legal del servicio deben definirse antes de publicar el aviso de privacidad final.

## Respaldos y restauración

Respaldar MongoDB con herramienta oficial `mongodump`, almacenamiento privado y secretos por entorno. Cifrar respaldos con el servicio de claves establecido del proveedor, restringir acceso y documentar rotación/retención. No copiar .env al repositorio ni publicar volcados en docs. Respaldar imágenes privadas y la configuración de recuperación del outbox por separado.

Restaurar solo en un entorno aislado con correo bloqueado. Antes de habilitar acceso, ejecutar el ciclo sobre datos vencidos y revisar estados `sending`/`uncertain` para impedir reenvíos antiguos. No reiniciar esos estados a ready de forma masiva. Comprobar cuentas de otros eventos, archivos eliminados y fecha efectiva de purga. El ensayo de restauración con infraestructura externa y la retención comercial no se han realizado en esta entrega; no se presenta como certificado.

## Validación reducida solicitada

Se mantienen las pruebas previas y se añaden casos básicos por función nueva. No se han efectuado pruebas de carga, auditoría WCAG formal ni certificación cross-browser. El piloto real necesita participantes autorizados y una decisión de lanzamiento independiente. Estos límites no deben confundirse con pruebas aprobadas.

## F8 y lanzamiento

Pagos/publicidad quedan deshabilitados hasta seleccionar proveedor, monto, reglas comerciales y credenciales sandbox. No se simula un pago aprobado ni se habilita un webhook sin verificar firma mediante el SDK oficial. El retorno del navegador nunca debe confirmar el beneficio. F8 no se puede declarar terminada sin estos datos y sin validar la operación comercial requerida por el contexto.
