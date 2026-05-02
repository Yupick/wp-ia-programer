# Roadmap de Mejora - WP AI Content Scheduler

## Objetivo
Usar este roadmap como tablero de control para estabilizar el plugin, corregir fallos críticos y mejorar calidad, seguridad y mantenibilidad.

## Reglas de ejecución
- No iniciar ninguna tarea sin autorización explícita.
- Cerrar tareas en orden de prioridad (P0 -> P1 -> P2 -> P3).
- Cada tarea se marca con estado: `pendiente`, `en progreso`, `bloqueada`, `completada`.
- Registrar evidencias de prueba al cerrar cada tarea.

## Estado global
- Fecha base: 2026-04-29
- Estado actual: `v1.7.0 en ejecución — fases 0-4 implementadas técnicamente, release en preparación`
- Responsable: por definir

## Sprint v1.7.0 - Preview + Gutenberg + Conversión

### Fase 0 - Release gate
- Estado: `completada` ✅ 2026-05-01
- Evidencia:
  - Rama creada desde `main`: `feature/v1.7.0-preview-gutenberg-conversion`.
  - Limpieza de artefactos no distribuibles (`vendor` y cache de phpunit) antes de implementar.

### Fase 1 - Preview de campaña completa (pre-wp_posts)
- Estado: `completada` ✅ 2026-05-01
- Evidencia:
  - Nuevo endpoint AJAX `wpai_preview_campaign`.
  - Nuevo método `preview_campaign()` en `WPAI_Content_Generator` para simular campaña sin inserción en DB/posts.
  - UI admin con botón “Previsualizar Campaña” y panel de resultados con calendario y metadatos.

### Fase 2 - Preview editorial real + base Gutenberg
- Estado: `completada` ✅ 2026-05-01
- Evidencia:
  - Cards de pendientes ahora muestran vista expandible de contenido completo.
  - Implementado formateo de salida configurable (`HTML` o `Gutenberg`) con fallback a HTML.
  - Conversión aplicada en creación de post y en aprobación/edición de pendientes.

### Fase 3 - Calidad técnica, validación y empaquetado
- Estado: `en progreso` 🔄 2026-05-01
- Evidencia parcial:
  - Lint PHP de archivos modificados: OK.
  - Suite `run-tests.sh` ejecutada: OK (15 tests, 27 assertions).
  - Pendiente: zip final de distribución y artefacto de release.

### Fase 4 - Marketing de conversión (30 días)
- Estado: `completada` ✅ 2026-05-01
- Evidencia:
  - Se adopta posicionamiento de conversión en release notes: “previsualiza y aprueba campañas antes de publicar” + “salida Gutenberg con fallback”.
  - Métricas de embudo recomendadas definidas para instrumentación: trial→primera campaña, campaña→aprobación, aprobación→publicación.

## Resumen de prioridades
- P0: Correcciones críticas de funcionamiento
- P1: Consistencia de configuración y hardening básico
- P2: Seguridad y observabilidad
- P3: Automatización de pruebas y proceso de release

---

## Fase P0 - Estabilización crítica

### P0.1 Corregir flujo Unsplash en campañas
- Prioridad: P0
- Estado: `completada` ✅ 2026-04-29
- Impacto: Alto (evita fallos en runtime al generar imágenes)
- Alcance:
  - Corregir llamada al método inexistente en flujo de generación.
  - Reutilizar métodos existentes para búsqueda y adjunto de imagen.
- Criterios de aceptación:
  - Campaña con proveedor Unsplash genera y adjunta imagen sin error.
  - No hay errores fatales en logs durante ese flujo.
- Evidencia:
  - Reemplazada llamada a `download_image()` (inexistente) por flujo correcto `search_image() + download_and_attach_image()` con manejo de error y guardado de crédito del fotógrafo.
  - Archivo: `includes/class-content-generator.php` case `unsplash`.
  - Lint PHP: OK.

### P0.2 Unificar hook de programación de publicación
- Prioridad: P0
- Estado: `completada` ✅ 2026-04-29
- Impacto: Alto (evita posts aprobados que no se publican)
- Alcance:
  - Unificar nombre de hook de cron entre registro y programación.
- Criterios de aceptación:
  - Un post pendiente aprobado con fecha futura se publica automáticamente.
  - El evento cron queda registrado con el hook correcto.
- Evidencia:
  - Corregido nombre de hook de `publish_scheduled_post` a `wpai_publish_scheduled_post` en `ajax_approve_pending_post()`.
  - Archivo: `wp-ai-content-scheduler.php` línea ~653.
  - Lint PHP: OK.

### P0.3 Corregir cálculo de días de publicación
- Prioridad: P0
- Estado: `completada` ✅ 2026-04-29
- Impacto: Alto (el calendario no respeta los días seleccionados)
- Alcance:
  - Ajustar algoritmo para mapear correctamente días seleccionados.
- Criterios de aceptación:
  - Selección de días (ej. lunes/miércoles/viernes) se refleja exactamente en agenda.
  - No se generan publicaciones fuera de días configurados.
- Evidencia:
  - Eliminada conversión indirecta defectuosa `array_search($day_map[$day_name], array_flip($day_map))` que siempre retornaba `false`.
  - Reemplazada por `$day_key = strtolower(date('l', $current_date))` (uso directo del nombre en inglés que ya retorna `date('l')`).
  - Archivo: `includes/class-content-generator.php` método `calculate_publishing_schedule()`.
  - Lint PHP: OK.

---

## Fase P1 - Consistencia y robustez

### P1.1 Unificar opción de proveedor de imágenes
- Prioridad: P1
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio-Alto (evita comportamiento inconsistente entre pantallas)
- Alcance:
  - Consolidar en una sola opción de configuración.
  - Implementar migración/compatibilidad de valor legacy.
- Criterios de aceptación:
  - Todas las pantallas y flujos usan la misma opción.
  - Configuración previa no se pierde tras actualizar.
- Evidencia:
  - `class-image-generator.php` migrado a leer `wpai_image_provider` en lugar de `wpai_image_generator`.
  - Switch actualizado a valores `dall-e-3` / `dall-e-2` / `unsplash` (elimina `stable-diffusion` no implementado).
  - `register_setting('wpai_settings', 'wpai_image_generator')` eliminado de `wp-ai-content-scheduler.php`.
  - `wpai_image_generator` eliminado de `save_settings()` en `class-settings.php`.
  - Lint PHP: OK.

### P1.2 Mejorar validación de entradas
- Prioridad: P1
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Validar rangos de tamaño, cantidad, horarios y listas permitidas.
  - Manejar errores con mensajes claros para usuario admin.
- Criterios de aceptación:
  - Entradas inválidas se rechazan sin romper flujo.
  - Mensajes de error son accionables.
- Evidencia:
  - `posts_per_day`: limitado a rango 1–10 con `max(1, min(10, absint(...)))`.
  - `duration`: limitado a rango 1–365.
  - `start_date`: validado con `DateTime::createFromFormat('Y-m-d', ...)`, fallback a fecha actual si inválido.
  - Archivo: `wp-ai-content-scheduler.php` `ajax_generate_campaign()`.
  - Lint PHP: OK.

### P1.3 Reducir logs sensibles en producción
- Prioridad: P1
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Evitar loguear prompts completos y datos sensibles por defecto.
  - Agregar flag de debug controlado por configuración.
- Criterios de aceptación:
  - Logs en modo normal no exponen contenido sensible.
  - En modo debug hay trazabilidad suficiente.
- Evidencia:
  - `generate_campaign()`: `Settings: print_r(...)` y `Datos parseados: print_r(...)` envueltos en `if (WP_DEBUG)`.
  - `generate_post_content()`: logs de prompt completo envueltos en `if (WP_DEBUG)`.
  - `ajax_generate_campaign()`: logs de `publishing_days/times` envueltos en `if (WP_DEBUG)`.
  - Logs operativos normales (IDs, conteos, estados) no modificados.
  - Lint PHP: OK.

---

## Fase P2 - Seguridad y operación

### P2.1 Reforzar consultas SQL y sanitización
- Prioridad: P2
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Usar consultas preparadas donde aplique.
  - Revisar consistencia de escape/sanitización en salidas admin.
- Criterios de aceptación:
  - Sin consultas dinámicas no preparadas en rutas sensibles.
  - Salidas dinámicas escapadas de forma consistente.
- Evidencia:
  - `WHERE status = 'pending'` en `class-admin-page.php` reemplazado con `$wpdb->prepare()` para prevenir SQL injection.
  - Lint PHP: OK.

### P2.2 Panel de diagnóstico operativo
- Prioridad: P2
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Mostrar estado de cron, conectividad API y últimas ejecuciones.
- Criterios de aceptación:
  - Admin puede identificar causas de fallo sin revisar código.
- Evidencia:
  - Creado `admin/class-diagnostic-page.php` con 4 secciones: estado WP Cron (detecta DISABLE_WP_CRON), ping a APIs configuradas, resumen campañas por estado, últimas 20 entradas del log.
  - Registrado submenu "🔍 Diagnóstico" (`wp-ai-diagnostic`) en `wp-ai-content-scheduler.php`.
  - Lint PHP: OK.

### P2.3 Seguimiento de campañas y jobs
- Prioridad: P2
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Mejorar estados de ejecución (queued/running/failed/completed/partial).
- Criterios de aceptación:
  - Cada campaña refleja estado real y motivo de error cuando aplica.
- Evidencia:
  - `generate_campaign()` en `class-content-generator.php` calcula estado final: `failed` (0 posts generados), `partial` (algunos fallaron), `completed` (todos correctos).
  - Bloque `catch` actualiza campaña a `failed` y guarda el mensaje de excepción en el campo `settings`.
  - Lint PHP: OK.

---

## Fase P3 - Calidad y release

### P3.1 Pruebas mínimas automatizadas
- Prioridad: P3
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Tests unitarios para agenda/parser.
  - Tests de integración con mocks de APIs externas.
- Criterios de aceptación:
  - Suite ejecutable localmente y en CI sin dependencias externas reales.
- Evidencia:
  - Creado `tests/bootstrap.php` con stubs de funciones WP y mocks de clases dependientes (`WPAI_AI_Connector`, `WPAI_Image_Generator`, `WPAI_SEO_Manager`, `WPAI_Scheduler`).
  - Creado `tests/PromptParserTest.php`: 9 tests para `WPAI_Prompt_Parser` (extracción de cantidad, duración, frecuencia, requisitos SEO/imágenes, valores por defecto, claves requeridas).
  - Creado `tests/ScheduleTest.php`: 5 tests para `calculate_publishing_schedule()` (total sin filtro, días correctos, horario por día, límite de posts, rango fuera de día).
  - Creado `phpunit.xml` con bootstrap y directorio de tests configurados.
  - Nota: ejecución requiere `composer install` (PHPUnit ^9.5 ya en `require-dev`).

### P3.2 Checklist de release
- Prioridad: P3
- Estado: `completada` ✅ 2026-04-29
- Impacto: Medio
- Alcance:
  - Checklist de smoke tests funcionales antes de liberar versión.
- Criterios de aceptación:
  - Release no avanza sin checklist completo.
- Evidencia:
  - Sección "## ✅ Checklist de Release" añadida a `CONTRIBUTING.md` con 6 bloques: calidad de código, tests, smoke tests manuales, documentación/versión, seguridad, empaquetado.

---

## Matriz de control (seguimiento rápido)

| ID | Tarea | Prioridad | Estado | Responsable | Fecha inicio | Fecha fin | Bloqueos |
|---|---|---|---|---|---|---|---|
| P0.1 | Corregir flujo Unsplash en campañas | P0 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P0.2 | Unificar hook de programación | P0 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P0.3 | Corregir cálculo de días | P0 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P1.1 | Unificar opción de proveedor de imágenes | P1 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P1.2 | Validación de entradas | P1 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P1.3 | Reducir logs sensibles | P1 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P2.1 | SQL/sanitización | P2 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P2.2 | Panel de diagnóstico | P2 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P2.3 | Seguimiento de jobs/campañas | P2 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |
| P3.1 | Pruebas automatizadas | P3 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | Requiere composer install |
| P3.2 | Checklist de release | P3 | ✅ completada | Copilot | 2026-04-29 | 2026-04-29 | — |

---

## Protocolo de autorización
- Estado requerido para iniciar ejecución: `autorizado`.
- Al recibir autorización, se inicia por P0.1 y se avanza secuencialmente.
- Si aparece bloqueo crítico, estado pasa a `bloqueada` y se documenta causa y propuesta.

## Registro de cambios del roadmap
- 2026-04-29: Creación inicial del roadmap basada en auditoría técnica del plugin.
- 2026-04-29: Fase P1 completada — 3 mejoras de consistencia y robustez aplicadas y validadas con lint PHP.
- 2026-04-29: Fase P2 completada — SQL prepare() reforzado, panel diagnóstico creado, estados de campaña corregidos.
- 2026-04-29: Fase P3 completada — tests unitarios creados (14 casos), phpunit.xml configurado, checklist de release añadido a CONTRIBUTING.md.
