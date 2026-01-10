# ✅ WP AI Content Scheduler v1.2.0 - LISTO PARA INSTALAR

## 🎯 Lo que se corrigió en esta versión:

### 1. **Días de publicación - ✅ ARREGLADO**
- Ahora respeta EXACTAMENTE los días seleccionados
- Ejemplo: Si seleccionas Lunes y Jueves, solo publica esos días
- Distribuye los posts correctamente según `posts_por_día` × número de semanas

### 2. **Horarios - ✅ ARREGLADO**  
- Cada día tiene su time picker independiente
- Los posts se publican a la hora exacta especificada
- Ejemplo: Lunes 09:00 - Jueves 14:30

### 3. **Fecha de inicio - ✅ ARREGLADO**
- Respeta la fecha de inicio seleccionada
- No usa la fecha actual, sino la que tú especificas

### 4. **Estado de borrador - ✅ ARREGLADO**
- Checkbox "Solicitar aprobación antes de publicar":
  - ✅ Marcado → Posts como DRAFT (no se publican)
  - ✅ Desmarcado → Posts como PENDING (se programan automáticamente)

### 5. **Generación de imágenes - ✅ ARREGLADO**
- Checkbox "Generar imágenes automáticamente":
  - ✅ Marcado → Descarga imagen de Unsplash, la sube a galería, la asigna como destacada
  - ✅ Desmarcado → No genera imagen

---

## 📊 Cambios Técnicos

```
Versión: 1.0.0 → 1.2.0
Autor: Cristian Saqueta Melo (csmelo@nightslayer.com.ar)
Fecha: 8 de enero de 2026
```

### Archivos Modificados:
- `wp-ai-content-scheduler.php` - Versionado + AJAX handlers
- `class-content-generator.php` - Lógica de cálculo y generación
- `admin-script.js` - Recolección correcta de datos
- `package.json` + `composer.json` - Versionado

### Clases Nuevas:
- `WPAI_Unsplash_API` - Búsqueda y descarga de imágenes (ya existe, mejorada)

---

## 📥 Instalación

1. **Desactiva** la versión anterior del plugin
2. **Descarga** `wp-ai-content-scheduler.zip` (versión v1.2.0)
3. **Sube** y **activa** el plugin
4. Abre WordPress y prueba en: **AI Content > Campañas**

---

## 🧪 Cómo Probar

1. Ve a **AI Content > Campañas**
2. Crea una nueva campaña:
   - **Nombre:** "Prueba v1.2.0"
   - **Prompt:** Tu prompt con temas
   - **Posts por día:** 1 o 2
   - **Duración:** 30 días
   - **Fecha de inicio:** La que quieras
   - **Días:** Selecciona Lunes y Jueves
   - **Horarios:** Lunes 09:00 - Jueves 14:30
   - **☑️ Solicitar aprobación** - marca esto
   - **☑️ Generar imágenes** - marca esto
3. Haz click en "Generar Contenido"
4. Espera a que se procese (verás el progreso)
5. Ve a **Campañas** y verás los posts generados como DRAFT

---

## 📝 Notas Importantes

- Los posts aparecerán como DRAFT en la lista de posts de WordPress
- Si desmarcas "Solicitar aprobación", se crean como PENDING y se programan automáticamente
- Las imágenes se suben a `wp-content/uploads/wpai-images/`
- Unsplash API es GRATIS y no necesita configuración extra

---

## 📞 Support

Si encuentras errores, revisa:
- `wp-content/debug.log` (activa `WP_DEBUG` en `wp-config.php`)
- `wp-content/uploads/wpai-debug.log` (JSON parsing)

