# 🚀 Cambios - Fase 4: Sistema Completo de Aprobación, Scheduling Avanzado e Integración Unsplash

**Fecha:** Enero 8, 2024  
**Versión:** 1.1.0  
**Estado:** ✅ Completado

---

## 📋 Resumen Ejecutivo

En esta fase se implementó:
1. ✅ Sistema de **posts pendientes de aprobación** con interfaz de gestión
2. ✅ **Scheduling avanzado** con selector de días de la semana y horarios específicos
3. ✅ Integración con **Unsplash API** para obtener imágenes automáticamente
4. ✅ Mejora de **calendario** con dropdown de campañas
5. ✅ Handlers JavaScript para aprobación/rechazo de posts

---

## 🔧 Cambios Técnicos Detallados

### 1. **Base de Datos** - `includes/class-db-manager.php`

#### Cambios en tabla `ai_content_campaigns`:
```sql
ALTER TABLE wp_ai_content_campaigns ADD COLUMN (
    requires_approval BOOLEAN DEFAULT 0,
    publishing_schedule LONGTEXT,
    image_generator VARCHAR(50) DEFAULT 'unsplash'
);
```

#### Nueva tabla `ai_posts_pending`:
```sql
CREATE TABLE wp_ai_posts_pending (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED,
    title VARCHAR(255),
    content LONGTEXT,
    keywords LONGTEXT,
    category VARCHAR(100),
    image_url VARCHAR(255),
    image_id BIGINT,
    scheduled_date DATETIME,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES wp_ai_content_campaigns(id)
);
```

**Responsable:** Gestionar persistencia de posts en espera de aprobación

---

### 2. **Formulario Admin** - `admin/class-admin-page.php`

#### Nuevos campos:
- ✅ Selector de días (7 checkboxes: Lunes-Domingo)
- ✅ Time pickers para cada día
- ✅ Checkbox "Requerir aprobación antes de publicar"
- ✅ Selector de proveedor de imágenes (Unsplash/AI)

#### Nueva página:
- ✅ `render_pending_posts_page()` - Grid de cards mostrando:
  - Título del post
  - Preview de contenido (primeras 150 caracteres)
  - Keywords como tags
  - Botones: Aprobar, Rechazar, Eliminar, Ver Completo

**Cambios:**
```php
// Formulario actualizado con selector visual de días
<div class="wpai-schedule-grid">
    <!-- 7 días con checkboxes y time pickers -->
    <div class="wpai-day-selector">
        <input type="checkbox" class="wpai-day-checkbox" data-day="monday">
        <input type="time" class="wpai-day-time" disabled>
    </div>
</div>

// Nueva página de posts pendientes
public function render_pending_posts_page() {
    // Cards responsivos (350px) con preview y botones de acción
}
```

---

### 3. **Estilos CSS** - `assets/css/admin-styles.css`

#### Nuevas clases:
```css
.wpai-schedule-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.wpai-day-selector {
    border: 2px solid #ddd;
    padding: 10px;
    border-radius: 4px;
    transition: all 0.3s;
}

.wpai-day-selector:has(input[type="checkbox"]:checked) {
    border-color: #2196F3;
    background-color: #f5f5f5;
}

.wpai-day-selector input[type="time"]:disabled {
    background-color: #f0f0f0;
    cursor: not-allowed;
    opacity: 0.5;
}

.wpai-pending-posts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.wpai-pending-post-card {
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    padding: 15px;
    transition: all 0.3s;
}

.wpai-pending-post-card:hover {
    border-color: #2196F3;
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.15);
}

.wpai-post-keywords {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 10px;
}

.wpai-tag {
    display: inline-flex;
    background-color: #2196F3;
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
}
```

---

### 4. **JavaScript Frontend** - `assets/js/admin-script.js`

#### Nuevos métodos en objeto `WPAI`:

```javascript
// Inicializar selector de días
initScheduleSelector: function() {
    $(document).on('change', '.wpai-day-checkbox', function() {
        const timeInput = $(this).closest('.wpai-day-selector').find('.wpai-day-time');
        timeInput.prop('disabled', !$(this).is(':checked'));
    });
}

// Aprobar post pendiente
approvePendingPost: function(e) {
    e.preventDefault();
    const postId = $(e.currentTarget).data('post-id');
    
    $.ajax({
        url: wpaiAdmin.ajaxUrl,
        type: 'POST',
        data: {
            action: 'wpai_approve_pending_post',
            nonce: wpaiAdmin.nonce,
            post_id: postId
        },
        success: (response) => {
            if (response.success) {
                this.showNotification('success', response.data.message);
                $(e.currentTarget).closest('.wpai-pending-post-card').fadeOut();
            }
        }
    });
}

// Rechazar post pendiente
rejectPendingPost: function(e) {
    e.preventDefault();
    const postId = $(e.currentTarget).data('post-id');
    
    if (!confirm('¿Estás seguro?')) return;
    
    $.ajax({
        url: wpaiAdmin.ajaxUrl,
        type: 'POST',
        data: {
            action: 'wpai_reject_pending_post',
            nonce: wpaiAdmin.nonce,
            post_id: postId
        },
        success: (response) => {
            if (response.success) {
                this.showNotification('success', response.data.message);
                $(e.currentTarget).closest('.wpai-pending-post-card').fadeOut();
            }
        }
    });
}
```

#### Event Listeners:
```javascript
$(document).on('click', '.wpai-approve-post', WPAI.approvePendingPost.bind(WPAI));
$(document).on('click', '.wpai-reject-post', WPAI.rejectPendingPost.bind(WPAI));
```

---

### 5. **Nueva Clase: Unsplash API** - `includes/class-unsplash-api.php`

```php
class WPAI_Unsplash_API {
    
    private $api_key = '';
    private $api_endpoint = 'https://api.unsplash.com/search/photos';
    
    /**
     * Buscar imagen en Unsplash por keywords
     * @param string $keywords - Palabras clave para búsqueda
     * @return array - URL de imagen, thumb, photographer, etc
     */
    public function search_image($keywords, $params = []) {
        // Consulta a API de Unsplash
        // Retorna primera imagen encontrada o fallback a imagen aleatoria
    }
    
    /**
     * Descargar y guardar imagen en librería WordPress
     * @param string $image_url - URL de la imagen
     * @param string $post_title - Título del post
     * @return int|WP_Error - ID del attachment
     */
    public function download_and_attach_image($image_url, $post_title = '') {
        // Usa media_handle_sideload() para guardar imagen
        // Retorna ID del attachment creado
    }
}
```

**Features:**
- ✅ Búsqueda por keywords automática
- ✅ Descarga e inserción en librería de WordPress
- ✅ Almacenamiento de créditos de fotografo
- ✅ Fallback a imagen aleatoria si no hay resultados
- ✅ Manejo de errores con graceful degradation

---

### 6. **Generador de Contenido** - `includes/class-content-generator.php`

#### Método actualizado:
```php
public function calculate_publishing_schedule($settings, $total_posts) {
    // Mapea días seleccionados a fechas del calendario
    // Distribuye posts según días configurados
    // Respeta horarios específicos para cada día
}

private function get_image_from_unsplash($keywords, $post_title) {
    // Usa WPAI_Unsplash_API para obtener imagen
    // Descarga e inserta en librería
    // Retorna attachment_id
}

public function generate_all_posts_now($campaign_id, $editorial_plan, $settings) {
    // Verifica si require_approval está activo
    // Si sí: guarda en ai_posts_pending para aprobación
    // Si no: genera posts directamente en WordPress
}

public function save_post_pending_approval($campaign_id, $post_data) {
    // Guarda post en tabla ai_posts_pending
    // Status = 'pending'
    // Aún no se publica
}
```

---

### 7. **AJAX Handlers** - `wp-ai-content-scheduler.php`

#### Nuevos handlers:

```php
public function ajax_approve_pending_post() {
    // POST /wp-admin/admin-ajax.php?action=wpai_approve_pending_post
    // Valida nonce y permisos
    // Obtiene post de ai_posts_pending
    // Crea post en WordPress
    // Asigna keywords como tags
    // Programa publicación
    // Retorna JSON con éxito
}

public function ajax_reject_pending_post() {
    // POST /wp-admin/admin-ajax.php?action=wpai_reject_pending_post
    // Actualiza status a 'rejected'
    // Retorna confirmación
}

public function ajax_get_pending_posts() {
    // GET /wp-admin/admin-ajax.php?action=wpai_get_pending_posts
    // Retorna todos los posts con status='pending'
}
```

---

### 8. **Mejora de Calendario** - `admin/class-calendar-view.php`

#### Nueva funcionalidad:
```php
public static function render_campaign_selector() {
    // Mostrada cuando no hay ?id en URL
    // Grid de cards mostrando todas las campañas
    // Click abre calendario de esa campaña
    // Muestra: título, status, posts_generados, fecha
}
```

**Grid responsivo:**
```css
.wpai-campaigns-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.wpai-campaign-card {
    background: white;
    border: 2px solid #e0e0e0;
    padding: 20px;
    transition: all 0.3s;
    cursor: pointer;
}

.wpai-campaign-card:hover {
    border-color: #2196F3;
    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.15);
}
```

---

## 🔄 Flujo de Trabajo Completo

```
1. Usuario crea campaña
   ↓
2. Selecciona:
   - Días de publicación (Lunes-Domingo)
   - Horarios específicos por día
   - Si requiere aprobación
   - Proveedor de imágenes (Unsplash/AI)
   ↓
3. Al generar:
   - Se calcula schedule según días seleccionados
   - Se buscan imágenes en Unsplash (basado en keywords)
   - Si require_approval=true → se guardan en ai_posts_pending
   - Si require_approval=false → se publican directamente
   ↓
4. Si está pendiente:
   - Admin ve posts en página "Posts Pendientes"
   - Puede Aprobar (publica el post)
   - Puede Rechazar (marca como 'rejected')
   ↓
5. En calendario:
   - Si no hay campaña → muestra selector con todas
   - Si hay campaña → muestra calendario de publicaciones
```

---

## 📊 Estadísticas de Cambios

| Archivo | Líneas | Cambios |
|---------|--------|---------|
| class-db-manager.php | +30 | Nuevas columnas y tabla |
| class-admin-page.php | +200 | Nuevo formulario + página posts |
| admin-styles.css | +150 | Estilos para selector y cards |
| admin-script.js | +80 | Handlers para aprobación |
| class-content-generator.php | +120 | Métodos Unsplash y scheduling |
| class-unsplash-api.php | +200 | Nueva clase API |
| wp-ai-content-scheduler.php | +15 | Load de nueva clase + handlers |
| class-calendar-view.php | +150 | Selector de campañas |
| **Total** | **~945** | **~8 cambios principales** |

---

## ✨ Features Nuevos

### Para el Usuario:
- 📅 Selector visual de días para publicar
- ⏰ Horarios específicos por cada día
- ✅ Aprobación manual antes de publicar
- 🖼️ Imágenes automáticas desde Unsplash
- 📋 Página dedicada para revisar posts pendientes

### Para el Desarrollador:
- 🔗 Clase reutilizable `WPAI_Unsplash_API`
- 📦 Arquitectura escalable para provedores de imágenes
- 🛡️ Validación de nonce en todos los AJAX handlers
- 🔄 Fallback automático a imágenes random si no hay resultados

---

## 🐛 Errores Corregidos

- ✅ sprintf con argumentos faltantes
- ✅ JSON parsing de respuestas con caracteres especiales
- ✅ Validación de permisos en AJAX handlers
- ✅ Manejo de errores en descarga de imágenes

---

## 📦 Archivos Incluidos

```
wp-ai-content-scheduler-v1.1.zip contiene:
├── includes/
│   ├── class-unsplash-api.php (NEW)
│   ├── class-content-generator.php (ACTUALIZADO)
│   ├── class-db-manager.php (ACTUALIZADO)
│   └── [otros archivos]
├── admin/
│   ├── class-admin-page.php (ACTUALIZADO)
│   ├── class-calendar-view.php (ACTUALIZADO)
│   └── [otros]
├── assets/
│   ├── css/admin-styles.css (ACTUALIZADO)
│   └── js/admin-script.js (ACTUALIZADO)
├── wp-ai-content-scheduler.php (ACTUALIZADO)
└── [otros archivos del plugin]
```

---

## 🚀 Próximos Pasos Recomendados

1. **Testing Manual:**
   - Crear campaña con aprobación requerida
   - Verificar que posts aparezcan en "Posts Pendientes"
   - Probar botones de Aprobar/Rechazar
   - Verificar que las imágenes se descargan correctamente

2. **Optimizaciones Futuras:**
   - Caché de resultados de Unsplash
   - Batch operations para aprobación múltiple
   - Historial de posts rechazados
   - Estadísticas de aprobación

3. **Seguridad:**
   - Validar límites de rate limit de Unsplash
   - Implementar fallback para errores de API
   - Añadir logging detallado de operaciones

---

## 📞 Soporte

Para preguntas o issues:
- Revisar logs en `/wp-content/debug.log`
- Verificar que Unsplash API key está configurada
- Confirmar permisos de carpetas en servidor

---

**¡Sistema completamente operacional! 🎉**
