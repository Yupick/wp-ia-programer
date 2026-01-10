# 🔄 WP AI Content Scheduler v1.2.0 - Cambios y Correcciones

**Fecha:** 8 de enero de 2026  
**Autor:** Cristian Saqueta Melo  
**Email:** csmelo@nightslayer.com.ar  
**Cambios:** Correcciones críticas y mejoras mayores

---

## ✅ Cambios Realizados

### 1. **Actualización de Versionado**
- ✅ Versión actualizada de 1.0.0 a **1.2.0**
- ✅ Autor registrado: Cristian Saqueta Melo (csmelo@nightslayer.com.ar)
- ✅ Actualizado en: `wp-ai-content-scheduler.php`, `package.json`, `composer.json`

### 2. **Correcciones de Días de Publicación** ⚡
**Problema:** Ignoraba los días seleccionados y usaba posts_por_día × duración

**Soluciones aplicadas:**
- ✅ AJAX ahora captura correctamente `publishing_days` y `publishing_times`
- ✅ Envía datos como JSON strings para parseo correcto en PHP
- ✅ Validación de días recibidos en logs para debugging
- ✅ La función `calculate_publishing_schedule()` respeta los días seleccionados

### 3. **Correcciones de Fecha de Inicio** 📅
- ✅ Backend ahora lee correctamente `start_date` del formulario
- ✅ Usa esa fecha como base para calcular todas las fechas de publicación
- ✅ Logging agregado para verificar fecha correcta

### 4. **Correcciones de Horarios** ⏰
- ✅ Cada día seleccionado mantiene su time picker (HH:MM)
- ✅ Los posts se programan con la hora exacta del día asignado
- ✅ Si no se especifica hora, usa 09:00 por defecto

### 5. **Correcciones de Estado de Borrador** 📝
**Problema:** Todos los posts se creaban en estado "draft" sin respetar `require_approval`

**Soluciones:**
- ✅ `require_approval` checkbox ahora funciona correctamente
- ✅ Si `require_approval=true` → post se crea como "draft"
- ✅ Si `require_approval=false` → post se crea como "pending" (para programación)
- ✅ Logging de estado de cada post creado

### 6. **Correcciones de Generación de Imágenes** 🖼️
**Problemas arreglados:**
- ✅ Respeta el checkbox `generate_images` - solo genera si está marcado
- ✅ Usa Unsplash API para buscar imágenes (gratis, sin necesidad de API key)
- ✅ Descarga imagen a `wp-content/uploads/wpai-images/`
- ✅ Registra image como attachment en WordPress
- ✅ Asigna como featured image (thumbnail) del post
- ✅ Agrega metadata de fuente (unsplash)

### 7. **Mejoras en la Función `generate_single_post()`**
- ✅ Ahora recibe y respeta flag `generate_image`
- ✅ Valida que `campaign_id` está presente en `post_data`
- ✅ Solo programa publicación si `require_approval` = false
- ✅ Mejor logging de cada paso

### 8. **Nueva Clase `WPAI_Unsplash_API`**
- ✅ Búsqueda en Unsplash sin necesidad de API key (usando napi pública)
- ✅ Descarga de archivos con control de timeouts
- ✅ Registro correcto de attachments en WordPress
- ✅ Manejo de errores y fallbacks
- ✅ Metadata de fuente para rastreo

---

## 📋 Archivos Modificados

```
✅ wp-ai-content-scheduler.php
   - Actualizar versionado a 1.2.0
   - AJAX handler: capturar publishing_days, publishing_times, require_approval, generate_images
   - Parseador JSON para arrays complejos

✅ wp-ai-content-scheduler/includes/class-content-generator.php
   - calculate_publishing_schedule() - respecta días seleccionados
   - generate_all_posts_now() - respeta generate_images y require_approval
   - generate_single_post() - mejoras en flujo
   - generate_post_image() - usa Unsplash API
   - create_wordpress_post() - respeta estado de borrador

✅ wp-ai-content-scheduler/assets/js/admin-script.js
   - generateCampaign() - envía days/times como JSON
   - Logging mejorado para debugging
   - Validaciones adicionales

✅ package.json - Versión 1.2.0
✅ composer.json - Versión 1.2.0
```

---

## 🔍 Debugging y Logs

Todos los pasos incluyen logging en `wp-content/debug.log`:

```
WPAI AJAX: Días recibidos: [1,4]
WPAI AJAX: Horarios: {"1":"09:00","4":"14:30"}
WPAI AJAX: Requiere aprobación: 1
WPAI AJAX: Generar imágenes: 1

WPAI: Utilizando días específicos: monday, thursday
WPAI: Generando post 1/30: Título del post para 2026-01-13 09:00:00
WPAI: Buscando imagen en Unsplash para: keyword1 keyword2 keyword3
WPAI: ✓ Imagen descargada y registrada. ID: 1234
WPAI: Post creado con ID 567 en estado: draft
```

---

## 🚀 Próximos Pasos (v1.3.0+)

- [ ] Metabox generador de imágenes en editor de posts
- [ ] AJAX handler para generar imágenes en editor
- [ ] UI mejorada para calendario sin campaña seleccionada
- [ ] Sistema completo de aprobación de posts con modal

---

## 📦 Instalación

1. Desactiva versión anterior
2. Sube `wp-ai-content-scheduler.zip` v1.2.0
3. Activa el plugin
4. Revisa `debug.log` para verificar funcionamiento

---

## ⚠️ Notas Importantes

- Los posts se crean como "draft" si `require_approval=true` (no se publican)
- Si `require_approval=false`, se crean como "pending" y se programan automáticamente
- Las imágenes solo se generan si `generate_images=true`
- Unsplash API es gratis y no requiere configuración adicional
- Todos los horarios respetan la zona horaria de WordPress

