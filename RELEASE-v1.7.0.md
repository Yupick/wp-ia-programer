# Release v1.7.0 - Preview Campaign + Gutenberg Conversion

## Resumen
Esta version mejora el flujo editorial con previsualizacion completa antes de publicar, conversion base a Gutenberg y mejoras enfocadas en conversion de usuario.

## Highlights
- Nueva previsualizacion de campana via AJAX antes de persistir en WordPress.
- Vista completa del contenido en pendientes para aprobacion mas segura.
- Nuevo setting de formato de salida: HTML clasico o Gutenberg.
- Conversion HTML -> bloques Gutenberg con fallback seguro a HTML.
- Refuerzo de handlers JS en acciones de pendientes.

## Cambios tecnicos principales
- Backend:
  - Nuevo endpoint `wpai_preview_campaign`.
  - Nuevo metodo `preview_campaign(...)` sin persistencia.
  - Nuevo formateo unificado de salida y conversion a bloques.
- Frontend Admin:
  - Boton y panel de preview de campana.
  - Mejoras visuales en previsualizacion completa de pendientes.
- Configuracion:
  - Opcion `wpai_content_output_format` (`html` / `gutenberg`).

## Validacion
- Lint PHP: OK.
- Tests: OK (15 tests, 27 assertions).

## Artefacto
- ZIP WordPress minimo:
  - `wp-ai-content-scheduler/dist/wp-ai-content-scheduler-v1.7.0.zip`

## Notas de compatibilidad
- La salida Gutenberg usa fallback a HTML para evitar bloqueos de publicacion.
- La funcionalidad previa en HTML se mantiene para compatibilidad retroactiva.
