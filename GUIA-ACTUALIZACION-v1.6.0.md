# 🚀 Guía de Actualización a v1.6.0

## Pasos para Actualizar el Plugin

### Opción 1: Actualización Directa (Recomendada)

Si ya tienes el plugin instalado en tu WordPress:

1. **Hacer backup de la base de datos** (por precaución)
   ```bash
   # En tu servidor
   wp db export backup-antes-v1.6.0.sql
   ```

2. **Desactivar el plugin actual**
   - WordPress Admin → Plugins
   - Buscar "WP AI Content Scheduler"
   - Clic en "Desactivar"

3. **Reemplazar archivos del plugin**
   ```bash
   # En tu servidor, navegar a plugins
   cd /path/to/wordpress/wp-content/plugins/
   
   # Backup del plugin anterior
   mv wp-ai-content-scheduler wp-ai-content-scheduler-backup-v1.5.0
   
   # Copiar nueva versión
   cp -r /path/to/nuevo/wp-ai-content-scheduler .
   ```

4. **Activar el plugin actualizado**
   - WordPress Admin → Plugins
   - Buscar "WP AI Content Scheduler"
   - Clic en "Activar"

5. **Verificar versión**
   - Ir a: AI Content → Configuración
   - En la parte superior debe aparecer: "Versión 1.6.0"

---

### Opción 2: Instalación Limpia (Si es primera vez)

1. **Subir el plugin**
   ```bash
   # Comprimir el plugin
   cd /path/to/wp-ai-content-scheduler/
   zip -r wp-ai-content-scheduler-v1.6.0.zip wp-ai-content-scheduler/
   ```

2. **Instalar desde WordPress**
   - WordPress Admin → Plugins → Añadir nuevo
   - Clic en "Subir plugin"
   - Seleccionar `wp-ai-content-scheduler-v1.6.0.zip`
   - Clic en "Instalar ahora"
   - Clic en "Activar plugin"

3. **Configuración inicial**
   - Ir a: AI Content → Configuración
   - Configurar:
     - ✅ API Key de Groq (para generación de contenido)
     - ✅ Proveedor de imágenes (Pollinations recomendado por ser gratis)
     - ✅ Opcionalmente: API Key de Unsplash si lo prefieres
   - Guardar cambios

---

## ✅ Verificación Post-Instalación

### 1. Verificar que todos los archivos se subieron correctamente:

```bash
# Estructura esperada:
wp-ai-content-scheduler/
├── admin/
│   ├── class-admin-page.php
│   ├── class-calendar-view.php
│   ├── class-image-generator-metabox.php
│   ├── class-image-generator-page.php          ← NUEVO
│   └── class-settings.php
├── assets/
│   ├── css/
│   │   ├── admin-styles.css
│   │   ├── metabox.css                         ← NUEVO
│   │   └── image-generator-page.css            ← NUEVO
│   └── js/
│       ├── admin-script.js
│       └── image-generator-page.js             ← NUEVO
├── includes/
│   ├── class-ai-connector.php
│   ├── class-content-generator.php
│   ├── class-db-manager.php
│   ├── class-huggingface-api.php               ← NUEVO
│   ├── class-image-generator.php
│   ├── class-pollinations-api.php
│   ├── class-prompt-parser.php
│   ├── class-scheduler.php
│   ├── class-seo-manager.php
│   └── class-unsplash-api.php
├── composer.json
├── package.json
└── wp-ai-content-scheduler.php
```

### 2. Verificar menú de administración:

Ir a: **WordPress Admin → AI Content**

Debe aparecer:
- ✅ Campañas
- ✅ **🎨 Generador de Imágenes** ← NUEVO
- ✅ 📋 Posts Pendientes
- ✅ Calendario
- ✅ Configuración

### 3. Probar nueva página de generador:

1. Clic en "🎨 Generador de Imágenes"
2. Debe cargar una página con:
   - Sidebar izquierda con formulario
   - Área principal vacía (esperando generación)
   - Sección de historial (vacía inicialmente)

### 4. Probar metabox refactorizado:

1. Editar cualquier post
2. Scroll hasta encontrar "🖼️ Generar Imagen con IA"
3. Debe mostrar:
   - Indicador del proveedor activo
   - Un solo textarea para prompt
   - Botón "Generar Imagen"
   - NO debe mostrar campo de contenido del post

### 5. Verificar configuración:

1. Ir a: AI Content → Configuración
2. Buscar sección "Generación de Imágenes"
3. Debe haber UN SOLO dropdown con 3 opciones:
   - 🆓 Pollinations.ai (GRATIS, sin API Key)
   - 🆓 Hugging Face (Stable Diffusion - GRATIS)
   - 📸 Unsplash (requiere API Key)

---

## 🧪 Tests Funcionales

### Test 1: Generar Imagen en Post (Metabox)

```
1. Editar un post de prueba
2. En metabox "Generar Imagen con IA":
   - Escribir: "modern office with plants"
   - Clic "Generar Imagen"
3. Esperar 5-20 segundos
4. Debe aparecer vista previa de la imagen
5. Clic "Usar como Destacada"
6. Actualizar post
7. Verificar que imagen aparece como destacada

✅ RESULTADO ESPERADO: Imagen asignada correctamente
```

### Test 2: Generación Múltiple (Nueva Página)

```
1. Ir a: AI Content → 🎨 Generador de Imágenes
2. Escribir prompt: "sunset over mountains"
3. Cantidad: 3
4. Tamaño: 1200x800
5. Clic "Generar Imágenes"
6. Esperar (~30-60 segundos)
7. Deben aparecer 3 imágenes diferentes
8. Verificar botones Guardar/Descargar funcionan

✅ RESULTADO ESPERADO: 3 imágenes generadas y guardadas
```

### Test 3: Historial de Prompts

```
1. En página de generador, generar imagen con prompt: "test 1"
2. Generar otra con prompt: "test 2"
3. Verificar que sidebar "Historial" muestra ambos
4. Clic en "test 1" del historial
5. Debe cargar el prompt en el textarea
6. Clic en botón basura (limpiar historial)
7. Confirmar
8. Historial debe quedar vacío

✅ RESULTADO ESPERADO: Historial funciona correctamente
```

### Test 4: Cambiar Proveedor

```
1. Ir a: AI Content → Configuración
2. Cambiar de Pollinations a Hugging Face
3. Guardar cambios
4. Ir a metabox en un post
5. Verificar que dice "Hugging Face" como proveedor actual
6. Generar una imagen
7. Debe usar SDXL (puede tardar ~20s primera vez)

✅ RESULTADO ESPERADO: Cambio de proveedor funciona
```

---

## 🔧 Solución de Problemas

### Problema: No aparece el menú nuevo "Generador de Imágenes"

**Solución:**
```bash
# Verificar que el archivo existe
ls -la wp-content/plugins/wp-ai-content-scheduler/admin/class-image-generator-page.php

# Si no existe, el archivo no se subió. Repetir instalación.

# Limpiar caché de WordPress
wp cache flush

# O desde admin: Desactivar y reactivar plugin
```

### Problema: Error "Class 'WPAI_HuggingFace_API' not found"

**Solución:**
```bash
# Verificar que el archivo existe
ls -la wp-content/plugins/wp-ai-content-scheduler/includes/class-huggingface-api.php

# Si no existe:
# 1. Copiar manualmente desde el repositorio
# 2. O reinstalar plugin completo
```

### Problema: CSS/JS no se cargan (página sin estilos)

**Solución:**
```bash
# Verificar permisos de archivos
chmod 644 wp-content/plugins/wp-ai-content-scheduler/assets/css/*.css
chmod 644 wp-content/plugins/wp-ai-content-scheduler/assets/js/*.js

# Limpiar caché del navegador: Ctrl+Shift+R (Chrome/Firefox)

# Verificar que archivos existen:
ls -la wp-content/plugins/wp-ai-content-scheduler/assets/css/metabox.css
ls -la wp-content/plugins/wp-ai-content-scheduler/assets/css/image-generator-page.css
ls -la wp-content/plugins/wp-ai-content-scheduler/assets/js/image-generator-page.js
```

### Problema: "Error al generar imagen" con Hugging Face

**Causa:** Modelo en frío, toma ~20s en inicializarse primera vez

**Solución:**
```
1. Esperar pacientemente (timeout configurado a 60s)
2. Si persiste después de 60s:
   - Cambiar temporalmente a Pollinations.ai
   - Reportar el error (puede ser mantenimiento de HF)
3. HuggingFace tiene límite de 1000 req/día gratis
   - Si lo superaste, esperar 24h o cambiar proveedor
```

### Problema: Historial no se guarda

**Solución:**
```bash
# Verificar que la tabla wp_options es escribible
# Desde WordPress Admin:
wp option get wpai_prompt_history

# Si devuelve error, hay problema de permisos en BD
# Contactar con hosting para revisar permisos MySQL
```

---

## 📊 Logs y Debugging

### Habilitar logs de WordPress:

Editar `wp-config.php`:

```php
// Agregar antes de "/* That's all, stop editing! */"
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### Ver logs del plugin:

```bash
# Los logs se escriben en:
tail -f wp-content/debug.log | grep WPAI

# Buscar errores específicos:
grep "WPAI Error" wp-content/debug.log

# Verificar generación de imágenes:
grep "Generando imagen" wp-content/debug.log
```

### Logs útiles que verás:

```
[WPAI] Generando imagen para post #123 con query: sunset usando: pollinations
WPAI: ✓ Imagen generada y registrada. ID: 456 (Proveedor: pollinations)
[WPAI] Usando días específicos: monday, wednesday, friday
```

---

## 🎯 Checklist Post-Actualización

Marca cada item al completarlo:

- [ ] ✅ Plugin activado sin errores
- [ ] ✅ Versión 1.6.0 visible en configuración
- [ ] ✅ Menú "Generador de Imágenes" aparece
- [ ] ✅ Página del generador carga correctamente
- [ ] ✅ Metabox refactorizado se ve bien
- [ ] ✅ Configuración muestra 3 proveedores
- [ ] ✅ Test de generación en metabox exitoso
- [ ] ✅ Test de generación múltiple exitoso
- [ ] ✅ Historial de prompts funciona
- [ ] ✅ Botones Guardar/Descargar funcionan
- [ ] ✅ No hay errores en consola del navegador
- [ ] ✅ No hay errores en debug.log

---

## 🆘 Soporte Adicional

Si después de seguir esta guía sigues teniendo problemas:

1. **Revisar documentación técnica:**
   - `CHANGELOG-v1.6.0.md` - Lista completa de cambios
   - `RESUMEN-v1.6.0.md` - Resumen ejecutivo
   - `ARQUITECTURA.md` - Estructura del código

2. **Verificar requisitos del sistema:**
   - WordPress 6.0+
   - PHP 7.4+
   - MySQL 5.7+ o MariaDB 10.2+
   - mod_rewrite habilitado

3. **Consultar logs:**
   ```bash
   # Error logs de PHP
   tail -f /var/log/php/error.log
   
   # Error logs de WordPress
   tail -f wp-content/debug.log
   
   # Error logs del servidor
   tail -f /var/log/apache2/error.log  # o nginx/error.log
   ```

4. **Contactar al desarrollador:**
   - Con logs relevantes
   - Descripción detallada del problema
   - Pasos para reproducir el error

---

## 🎉 ¡Felicidades!

Si llegaste hasta aquí y todos los tests pasaron, tu instalación de **WP AI Content Scheduler v1.6.0** está lista y funcionando correctamente.

**Disfruta de las nuevas características:**
- 🆓 2 proveedores de IA totalmente gratis
- 🎨 Generador dedicado con historial
- ✨ Metabox mejorado y más limpio
- 🖼️ Generación múltiple de imágenes

---

*¿Dudas? Consulta la documentación completa en el directorio del plugin.*
