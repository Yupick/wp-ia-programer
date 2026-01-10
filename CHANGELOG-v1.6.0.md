# WP AI Content Scheduler - Changelog v1.6.0

## 🎉 Versión 1.6.0 - Actualización Mayor

**Fecha:** Enero 2025

### ✨ Nuevas Características

#### 🖼️ Generador de Imágenes IA - Nueva Página Dedicada
- **Nueva página en menú:** "🎨 Generador de Imágenes" accesible desde el menú principal de AI Content
- **Interfaz mejorada:** Diseño moderno con sidebar de controles y área de resultados en grid
- **Generación múltiple:** Genera hasta 4 imágenes simultáneamente con diferentes seeds
- **Historial de prompts:** Sistema de historial que guarda los últimos 50 prompts utilizados
  - Haz clic en cualquier prompt del historial para reutilizarlo
  - Botón para limpiar el historial completo
  - Muestra fecha, hora y cantidad de imágenes generadas
- **Opciones de tamaño:** Múltiples resoluciones disponibles (1024x1024, 1200x800, 1920x1080, 800x1200)
- **Acciones por imagen:**
  - Guardar en galería de medios
  - Descargar directamente
- **Barra de progreso:** Indicador visual durante la generación

#### 🆓 Nuevo Proveedor de Imágenes: Hugging Face
- **Integración de Stable Diffusion XL** vía API pública de Hugging Face
- **Totalmente GRATUITO:** Hasta 1000 requests/día sin necesidad de API key
- **Alta calidad:** Modelo SDXL para generación de imágenes realistas
- **Traducción automática:** Traduce conceptos básicos del español al inglés automáticamente

#### ⚙️ Configuración Unificada
- **Un solo selector de proveedor** en Configuración
- Opciones disponibles:
  - 🆓 **Pollinations.ai** (Flux Pro - Gratis, sin API key)
  - 🆓 **Hugging Face** (Stable Diffusion XL - Gratis, sin API key)
  - 📸 **Unsplash** (Fotos reales - Requiere API key gratuita)
- Eliminado selector duplicado que causaba confusión
- El proveedor seleccionado se usa en todas las funciones del plugin

### 🔧 Mejoras en Metabox del Editor

#### Interfaz Rediseñada
- **Eliminado:** Campo de texto de solo lectura con contenido del post (innecesario)
- **Simplificado:** Solo un textarea para el prompt de la imagen
- **Indicador del proveedor:** Muestra el proveedor activo y enlace a configuración
- **Nuevos botones de acción:**
  - ⭐ **Usar como Destacada:** Asigna la imagen generada como imagen destacada del post
  - 🖼️ **Guardar en Galería:** Guarda la imagen en la biblioteca de medios
  - ❌ **Cancelar:** Descarta la imagen generada
- **Estilos modernos:** CSS externo en `assets/css/metabox.css` con animaciones suaves
- **Mejor UX:** Estados visuales claros (loading, success, error)

### 📁 Nuevos Archivos Creados

```
wp-ai-content-scheduler/
├── includes/
│   └── class-huggingface-api.php          # Nueva clase para integración SDXL
├── admin/
│   └── class-image-generator-page.php     # Página dedicada del generador
├── assets/
│   ├── css/
│   │   ├── metabox.css                    # Estilos del metabox refactorizado
│   │   └── image-generator-page.css       # Estilos de la página generadora
│   └── js/
│       └── image-generator-page.js        # JavaScript de la página generadora
```

### 🔄 Archivos Modificados

#### `wp-ai-content-scheduler.php`
- Versión actualizada: 1.5.0 → **1.6.0**
- Agregado: `require_once` para `class-huggingface-api.php`
- Agregado: `require_once` para `class-image-generator-page.php`
- Agregado: Inicialización de `WPAI_Image_Generator_Page`
- Agregado: Nuevo submenu "🎨 Generador de Imágenes"

#### `admin/class-settings.php`
- **Unificado:** Selector de proveedor de imágenes
- **Agregado:** Opción "HuggingFace" al dropdown
- **Eliminado:** Selector duplicado "Generador de Imágenes" (dalle-3/dalle-2)
- **Actualizado:** Textos de ayuda para reflejar proveedores gratuitos

#### `admin/class-image-generator-metabox.php`
- **Eliminado:** Textarea de contenido del post (solo lectura)
- **Rediseñado:** Interfaz completa con nuevo CSS externo
- **Agregado:** Detección automática del proveedor configurado
- **Agregado:** Nuevos botones (Destacada/Galería/Cancelar)
- **Mejorado:** Handler AJAX ahora soporta los 3 proveedores con switch
- **Agregado:** Integración con `metabox.css` para estilos consistentes

#### `includes/class-content-generator.php`
- **Refactorizado:** Método `generate_post_image()` ahora usa switch statement
- **Agregado:** Soporte para los 3 proveedores (Pollinations, HuggingFace, Unsplash)
- **Mejorado:** Detección del proveedor desde `get_option('wpai_image_provider')`
- **Agregado:** Manejo específico para cada proveedor con sus particularidades
- **Mejorado:** Logs más detallados indicando el proveedor usado

#### `package.json` y `composer.json`
- Versión actualizada: 1.5.0 → **1.6.0**

### 🎨 Características de la Nueva Clase HuggingFace

```php
class WPAI_HuggingFace_API {
    generate_image($prompt, $options)      // Genera imagen con SDXL
    download_and_attach_image(...)         // Descarga y crea attachment WP
    translate_prompt_if_needed($prompt)    // Traduce términos básicos ES→EN
}
```

**Características técnicas:**
- Endpoint: `https://api-inference.huggingface.co/models/stabilityai/stable-diffusion-xl-base-1.0`
- Timeout: 60 segundos (para esperar la inicialización del modelo)
- Formato de salida: PNG
- Detección de errores JSON vs binary
- Traducción automática de términos comunes (paisaje, ciudad, naturaleza, etc.)

### 🎯 Flujo de Trabajo Mejorado

#### Para Generación en Posts:
1. Editar cualquier post
2. En el metabox "🖼️ Generar Imagen con IA":
   - Ver el proveedor actual
   - Escribir prompt (opcional, usa el título si está vacío)
   - Clic en "Generar Imagen"
3. Vista previa aparece con opciones:
   - Asignar como imagen destacada
   - Guardar en galería
   - Cancelar

#### Para Generación Masiva:
1. Ir a "AI Content" → "🎨 Generador de Imágenes"
2. Escribir prompt descriptivo
3. Seleccionar cantidad (1-4) y tamaño
4. Clic en "Generar Imágenes"
5. Visualizar todas las imágenes generadas
6. Acciones individuales: Guardar o Descargar
7. El prompt se guarda automáticamente en el historial

### 📊 Compatibilidad

- **WordPress:** 6.0+
- **PHP:** 7.4+
- **Navegadores:** Modernos con soporte para CSS Grid y Flexbox
- **Dependencias:** jQuery (incluido en WordPress)

### 🐛 Correcciones de Bugs

- Eliminada duplicación de controles de proveedor de imágenes
- Corregido: Metabox mostraba contenido del post innecesariamente
- Corregido: Configuración no se aplicaba consistentemente en todas las funciones
- Mejorado: Manejo de errores en generación de imágenes

### 🚀 Mejoras de Rendimiento

- CSS y JS externalizados (no inline)
- Carga condicional de assets solo en páginas relevantes
- Reducido tamaño del DOM eliminando campos innecesarios
- Caché de historial en opciones de WordPress

### 📝 Notas de Actualización

**Para usuarios existentes:**
- La configuración de proveedor de imágenes se mantiene
- Los posts existentes no se ven afectados
- El historial de prompts comienza vacío (se llena con uso)
- No se requiere migración de base de datos

**Recomendaciones:**
1. Revisar la configuración en "AI Content" → "Configuración"
2. Verificar que el proveedor seleccionado sea el deseado
3. Probar el nuevo generador con un prompt simple
4. Si usas Unsplash, asegurar que la API key esté configurada

### 🔮 Próximas Características (Roadmap)

- [ ] Editor de imágenes con crop y filtros
- [ ] Más proveedores gratuitos (DALL-E mini, etc.)
- [ ] Presets de prompts predefinidos
- [ ] Integración con posts existentes (regenerar imágenes)
- [ ] Galería de imágenes generadas con búsqueda
- [ ] Exportar/importar historial de prompts

### 🙏 Créditos

- **Pollinations.ai:** Por su API gratuita de generación con Flux
- **Hugging Face:** Por la infraestructura de Stable Diffusion XL
- **Unsplash:** Por su biblioteca de fotografías de alta calidad

---

## 🔗 Links Útiles

- [Documentación completa](README.md)
- [Casos de uso](CASOS-DE-USO.md)
- [Arquitectura del plugin](ARQUITECTURA.md)
- [Guía de instalación](INSTRUCCIONES-INSTALACION-MANUAL.md)

---

**¿Preguntas o problemas?** Abre un issue en el repositorio o consulta la documentación.
