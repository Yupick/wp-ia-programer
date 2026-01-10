# 🖼️ WP AI Content Scheduler v1.3.0 - Generador de Imágenes en Editor

**Fecha:** 8 de enero de 2026  
**Autor:** Cristian Saqueta Melo (csmelo@nightslayer.com.ar)  
**Cambios:** Mejora menor (nueva funcionalidad)

---

## ✨ Nueva Característica: Metabox Generador de Imágenes

### **¿Qué es?**
Ahora en el editor de posts tendrás una caja nueva llamada "🖼️ Generar Imagen con IA" que te permite:
- ✅ Generar imágenes directamente desde el editor
- ✅ Usar el contenido del post automáticamente
- ✅ Escribir un prompt personalizado si quieres
- ✅ Ver preview antes de asignarla
- ✅ Asignar como imagen destacada con un click

---

## 🎯 Cómo Funciona

### **Paso 1: Edita un post**
- Ve a **Posts > Editar** (cualquier post)
- Baja hasta encontrar la caja **"🖼️ Generar Imagen con IA"**

### **Paso 2: Elige cómo generar la imagen**
**Opción A - Automático (recomendado):**
- Deja el campo "Prompt personalizado" vacío
- Click en "Generar Imagen"
- La IA usará las primeras palabras del contenido

**Opción B - Prompt personalizado:**
- Escribe algo como: "paisaje de montaña al atardecer"
- Click en "Generar Imagen"

### **Paso 3: Confirma la imagen**
- Se genera la imagen (verás un spinner)
- Ves preview + fuente (Unsplash)
- Click "✅ Usar esta imagen" → ¡Asignada como destacada!

---

## 📋 Interfaz de la Caja

```
┌─ 🖼️ Generar Imagen con IA ────────────────────┐
│                                                │
│ 📄 Contenido del post                         │
│ [Primeros 500 caracteres del post...]         │
│ (Solo lectura)                                │
│                                                │
│ 💬 Prompt personalizado (opcional)             │
│ [Escribe un prompt aquí...]                   │
│                                                │
│ [🎨 Generar Imagen]                           │
│                                                │
│ ┌─ Vista Previa (si se genera) ──────────┐   │
│ │                                        │   │
│ │  [IMAGEN GENERADA]                    │   │
│ │                                        │   │
│ │  Fuente: Unsplash                      │   │
│ │  [✅ Usar esta imagen] [❌ Cancelar]   │   │
│ │                                        │   │
│ └────────────────────────────────────────┘   │
│                                                │
└────────────────────────────────────────────────┘
```

---

## 🚀 Características Técnicas

### **Clase Nueva: `WPAI_Image_Generator_Metabox`**
- Renderiza la caja en el editor (solo si es post)
- AJAX handler para generar imágenes
- Validación de nonce para seguridad
- Estilos CSS modernos incluidos
- JavaScript para interactividad

### **AJAX Action:**
```
POST wp-admin/admin-ajax.php?action=wpai_generate_post_image
```

### **Parámetros:**
- `post_id` - ID del post
- `prompt` - Prompt personalizado (opcional)
- `content` - Contenido del post
- `nonce` - Verificación de seguridad

### **Respuesta:**
```json
{
  "success": true,
  "data": {
    "image_id": 1234,
    "image_url": "https://...jpg",
    "source_url": "https://unsplash.com/..."
  }
}
```

---

## 📦 Archivos Nuevos/Modificados

```
✅ wp-ai-content-scheduler/admin/class-image-generator-metabox.php (NUEVO)
✅ wp-ai-content-scheduler/wp-ai-content-scheduler.php (cargar clase)
✅ package.json - Versión 1.3.0
✅ composer.json - Versión 1.3.0
```

---

## 🔒 Seguridad

- ✅ Verificación de nonce (`wpai_generate_image_nonce`)
- ✅ Verificación de permisos (`current_user_can('edit_post')`)
- ✅ Sanitización de inputs
- ✅ Escapado de outputs

---

## 📝 Instalación

1. **Desactiva** v1.2.0
2. **Sube** `wp-ai-content-scheduler.zip` (v1.3.0)
3. **Activa** el plugin
4. Ve a cualquier post y verás la nueva caja

---

## ✅ Lo que se mantiene

- Todas las correcciones de v1.2.0
- Generación de campañas
- Sistema de aprobación
- Calendario
- Todas las características anteriores

---

## 🎨 Estilos CSS

La caja incluye estilos propios:
- Diseño limpio y minimalista
- Spinner de carga animado
- Mensajes de éxito/error
- Preview responsive
- Botones estilo WordPress

---

## 🧪 Cómo Probar

1. Crea una campaña con imágenes habilitadas
2. Espera a que se generen los posts
3. Ve a **Posts > Editar** (un post generado)
4. Baja hasta "🖼️ Generar Imagen con IA"
5. Escribe un prompt o deja vacío
6. Click en "Generar Imagen"
7. Confirma con "✅ Usar esta imagen"

---

## 📊 Cambios de Versionado

```
v1.2.0 → v1.3.0 (cambio menor)
Diferencia: Nueva caja/funcionalidad sin breaking changes
```

---

## 💡 Notas

- Las imágenes se buscan en Unsplash (API gratis)
- Se descarga automáticamente a `wp-content/uploads/wpai-images/`
- Se registra como attachment en WordPress
- Se asigna como imagen destacada al confirmar
- Puedes regenerar imágenes cuantas veces quieras

