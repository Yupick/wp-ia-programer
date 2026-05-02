# Release v1.7.1 - Correcciones de flujo de campaña y calendario

## Resumen
Esta versión corrige tres incidencias funcionales detectadas en administración:
- exigir preview antes de guardar una campaña,
- evitar errores al eliminar campañas por doble confirmación,
- corregir el selector de campañas del calendario (error SQL por columna inexistente).

## Cambios incluidos
- Se fuerza previsualización vigente antes de permitir "Generar Contenido".
- Se elimina la confirmación duplicada de borrado de campaña.
- Se bloquea el botón durante eliminación y se recarga la página tras éxito.
- Se corrige query de calendario usando `campaign_name AS title`.

## Validación
- Lint PHP: OK.
- Tests: OK (15 tests, 27 assertions).

## Artefacto
- `wp-ai-content-scheduler/dist/wp-ai-content-scheduler-v1.7.1.zip`
