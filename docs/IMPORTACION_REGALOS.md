# Extracción de referencias de regalos

Actualizado: 23/12/2026. El objetivo es proponer nombre, descripción e imagen; la cantidad la decide el usuario y se conserva el enlace original.

## Resultado real de los enlaces recibidos

Comprobación desde el mismo contenedor de la app, mediante scripts/diagnose-gift-links.php:

| Tienda | Respuesta observada | Resultado |
|---|---|---|
| Motherna | HTTP 429, Retry-After 60 | rate_limited; no se busca una ruta alternativa |
| Falabella | HTTP 403 | blocked; no se reintenta por otra vía |
| Mercado Libre | HTTP 200, título genérico «Mercado Libre», sin datos de producto | interactive_page; no se usa el nombre de la tienda como nombre del regalo |
| Minibee | HTTP 429, Retry-After 60 | rate_limited; no se busca una ruta alternativa |

No se consiguió extraer automáticamente ninguno de estos cuatro productos desde este entorno. Que los tests simulados aprueben no cambia este resultado real. Las respuestas pueden variar por fecha, red y política de la tienda.

## Mejoras implementadas

- Parser por capas: JSON-LD Product/ProductGroup (incluye tipos con URL completa), microdatos de producto, Open Graph, Twitter Cards y elementos visibles del producto.
- Usa el primer valor no vacío, no deja que un campo estructurado vacío tape un metadato útil. Recopila varias imágenes publicadas y prueba hasta tres, dentro del presupuesto total.
- Adaptador de Shopify: solo tras obtener correctamente una página Shopify, consulta el endpoint público documentado /products/{handle}.js si faltan campos o hay variante seleccionada. Respeta la variante del enlace. No se usa para rodear un 403/429.
- PHP GD ahora compila con WebP. Antes se ofrecía WebP en Accept pero el entorno no podía decodificarlo. Se mantienen JPEG privados, tamaños y límites de imagen.
- HTML hasta 3 MB, JSON hasta 1 MB, imagen hasta 5 MB. Decodificación limitada de gzip/deflate y conversión de charset declarado a UTF-8. Presupuesto de descarga de 25 s, además de límites de conexión, contenido y redirecciones.
- Caché de resultados públicos recuperados de 10 minutos. Pausa por host ante 403/429 y respeto de Retry-After (acotado de 60 s a 24 h). Sin reintentos automáticos frente a denegación.
- Se retiran parámetros de seguimiento utm/matt/cq/gclid/fbclid para consultar/cachear. Se conservan variant, pdp_filters y los demás parámetros funcionales; el regalo conserva la URL introducida por el usuario.
- Errores diferenciados de bloqueo, límite de consultas, página interactiva, conectividad y ausencia de metadatos. Conserva la información parcial y la carga manual.
- Conservadas las restricciones de HTTPS público/443, DNS validado y fijado a cURL, sin proxy del entorno ni credenciales de usuario, verificación por redirección, cuotas y permisos.

## Siguiente capa para contenido generado con JavaScript

No se implementó ni se probó un navegador renderizado en este incremento. Un navegador puede permitir leer el DOM después de ejecutar JavaScript; no garantiza que una tienda permita el acceso ni resuelve por sí solo un HTTP 403/429.

Una implementación posterior debería ejecutarse en un contenedor separado del PHP/MongoDB/Redis, sin puertos de depuración públicos ni datos de la cuenta. Debe validar todas las navegaciones y subrecursos con control de salida de red, limitar tiempo/memoria/concurrencia, descartar perfiles/cookies tras cada consulta y extraer solo el producto seleccionado. La alternativa gestionada es una API de contenido renderizado con credenciales y límites de consumo definidos por el propietario. No configurar ni contratar un proveedor sin contar con esas decisiones y credenciales. No resolver CAPTCHAs ni rotar identidades para evadir negativas de la tienda.

Para tiendas que exigen autorización, usar su integración autorizada. Mientras tanto, el enlace y la edición manual siguen disponibles. No declarar compatibilidad universal ni compatibilidad con las cuatro muestras mientras no exista una verificación real positiva.

## Fuentes primarias consultadas

- [Shopify: Product API](https://shopify.dev/docs/api/ajax/reference/product): endpoint público de producto para tiendas Shopify.
- [Shopify: alcance de Ajax API](https://shopify.dev/docs/api/ajax): se limita a temas alojados en Shopify; no equivale a una API universal de todas las tiendas.
- [Schema.org: Product](https://schema.org/Product): datos estructurados del producto.
- [Open Graph](https://ogp.me/): metadatos y múltiples imágenes.
- [Playwright: Pages](https://playwright.dev/docs/pages): navegación y contenido de páginas.
- [Browserless: Content API](https://docs.browserless.io/rest-apis/content): opción gestionada de HTML renderizado; no se configuró ni se transmitieron URLs a ese proveedor.

## Validación

Imagen Docker dev reconstruida con soporte WebP confirmado, app/worker/scheduler recreados y web reiniciada. Suite de 49 pruebas/592 aserciones aprobada; después se revalidó el caso Shopify (13 aserciones) al reforzar conservación de datos cuando falla la API opcional. Tres casos nuevos básicos cubren metadatos alternativos/compresión/charset, Shopify-variante-WebP-caché y pausa de solicitudes. Los sitios de las pruebas automatizadas usan Http::fake. La tabla de tiendas procede de una comprobación real independiente. HTTP /up 200. Sin nuevas dependencias Composer ni Vite, sin navegador ni servicio de pago añadido.
