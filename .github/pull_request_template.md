## Cambio

Describir el problema y el comportamiento resultante.

## Validación

- [ ] `scripts/verify.ps1` aprobado en el entorno correspondiente.
- [ ] Sin secretos ni datos reales en código, fixtures o logs.
- [ ] Documentación y memoria actualizadas cuando corresponda.
- [ ] Revisada la auditoría de dependencias; la excepción actual de Laravel 11 no autoriza producción.

## Promoción

- Flujo normal: feature → dev → qa → main.
- Hotfix: hotfix/* desde main → PR a main → reintegrar main a qa/dev.
- La promoción de ramas no despliega infraestructura externa.
