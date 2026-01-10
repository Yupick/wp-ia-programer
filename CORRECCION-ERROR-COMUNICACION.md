# 🔧 Corrección: Error de Comunicación al Generar Contenido

**Fecha:** 7 de enero de 2026  
**Versión:** 1.0.1

## 🐛 Problema Reportado

Al intentar generar contenido con el plugin, aparecía un **error de comunicación**, a pesar de que la API key estaba configurada correctamente.

## 🔍 Diagnóstico

El problema principal era que **los handlers AJAX no estaban registrados** en el archivo principal del plugin. El JavaScript enviaba peticiones AJAX, pero WordPress no tenía ningún endpoint configurado para procesarlas.

### Errores Encontrados:

1. ❌ **Handlers AJAX faltantes:** No existían `wp_ajax_wpai_generate_campaign` ni `wp_ajax_wpai_get_campaign_progress`
2. ❌ **Método stats incompleto:** `get_campaign_stats()` no devolvía el formato esperado por el frontend
3. ❌ **Campo name vs campaign_name:** Discrepancia en nombres de campos entre backend y frontend
4. ❌ **Evento JavaScript:** El formulario no capturaba correctamente el evento submit

## ✅ Correcciones Realizadas

### 1. **Archivo Principal: wp-ai-content-scheduler.php**

#### Agregados Handlers AJAX (Líneas 86-90)
```php
// AJAX handlers
add_action('wp_ajax_wpai_generate_campaign', array($this, 'ajax_generate_campaign'));
add_action('wp_ajax_wpai_get_campaign_progress', array($this, 'ajax_get_campaign_progress'));
```

#### Nuevo Método: ajax_generate_campaign() (Líneas 228-282)
```php
/**
 * AJAX: Generar campaña
 */
public function ajax_generate_campaign() {
    // Verificar nonce
    check_ajax_referer('wpai-admin-nonce', 'nonce');
    
    // Verificar permisos
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array(
            'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
        ));
    }
    
    // Validar datos requeridos
    if (empty($_POST['prompt'])) {
        wp_send_json_error(array(
            'message' => __('El prompt es obligatorio.', 'wp-ai-content-scheduler')
        ));
    }
    
    try {
        // Preparar datos
        $prompt = sanitize_textarea_field($_POST['prompt']);
        $settings = array(
            'campaign_name' => sanitize_text_field($_POST['campaign_name'] ?? ''),
            'posts_per_day' => absint($_POST['posts_per_day'] ?? 2),
            'duration' => absint($_POST['duration'] ?? 30),
            'start_date' => sanitize_text_field($_POST['start_date'] ?? date('Y-m-d')),
            'ai_model' => sanitize_text_field($_POST['ai_model'] ?? 'gpt-4'),
            'image_generator' => sanitize_text_field($_POST['image_generator'] ?? 'dalle-3')
        );
        
        // Generar campaña
        $generator = new WPAI_Content_Generator();
        $result = $generator->generate_campaign($prompt, $settings);
        
        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message'],
                'campaign_id' => $result['campaign_id'],
                'total_posts' => $result['total_posts']
            ));
        } else {
            wp_send_json_error(array(
                'message' => $result['error']
            ));
        }
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => sprintf(
                __('Error: %s', 'wp-ai-content-scheduler'),
                $e->getMessage()
            )
        ));
    }
}
```

#### Nuevo Método: ajax_get_campaign_progress() (Líneas 284-321)
```php
/**
 * AJAX: Obtener progreso de campaña
 */
public function ajax_get_campaign_progress() {
    // Verificar nonce
    check_ajax_referer('wpai-admin-nonce', 'nonce');
    
    // Verificar permisos
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array(
            'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
        ));
    }
    
    $campaign_id = absint($_POST['campaign_id'] ?? 0);
    
    if (!$campaign_id) {
        wp_send_json_error(array(
            'message' => __('ID de campaña inválido.', 'wp-ai-content-scheduler')
        ));
    }
    
    try {
        $generator = new WPAI_Content_Generator();
        $stats = $generator->get_campaign_stats($campaign_id);
        
        if ($stats) {
            wp_send_json_success($stats);
        } else {
            wp_send_json_error(array(
                'message' => __('No se pudo obtener el progreso de la campaña.', 'wp-ai-content-scheduler')
            ));
        }
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => $e->getMessage()
        ));
    }
}
```

### 2. **Generador: class-content-generator.php**

#### Corregido create_campaign() (Líneas 141-162)
Cambiado de `$settings['name']` a `$settings['campaign_name']`:
```php
$campaign_name = isset($settings['campaign_name']) && !empty($settings['campaign_name']) 
    ? $settings['campaign_name'] 
    : 'Campaña ' . date('Y-m-d H:i');
```

#### Mejorado get_campaign_stats() (Líneas 329-374)
Ahora devuelve formato completo esperado por el frontend:
```php
public function get_campaign_stats($campaign_id) {
    global $wpdb;
    
    $campaign_table = $wpdb->prefix . 'ai_content_campaigns';
    $posts_table = $wpdb->prefix . 'ai_generated_posts';
    
    $campaign = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $campaign_table WHERE id = %d",
        $campaign_id
    ));
    
    if (!$campaign) {
        return null;
    }
    
    $posts = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $posts_table WHERE campaign_id = %d ORDER BY scheduled_date ASC",
        $campaign_id
    ));
    
    $posts_generated = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $posts_table 
         WHERE campaign_id = %d AND generation_status = 'completed'",
        $campaign_id
    ));
    
    $posts_published = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $posts_table 
         WHERE campaign_id = %d AND post_id IS NOT NULL",
        $campaign_id
    ));
    
    $progress = $campaign->total_posts > 0 
        ? ($posts_generated / $campaign->total_posts) * 100 
        : 0;
    
    return array(
        'campaign' => $campaign,
        'posts' => $posts,
        'status' => $progress >= 100 ? 'completed' : 'in_progress',
        'progress' => $progress,
        'total_posts' => (int) $campaign->total_posts,
        'posts_generated' => (int) $posts_generated,
        'posts_published' => (int) $posts_published,
        'recent_posts' => array_slice($posts, 0, 10)
    );
}
```

### 3. **JavaScript: admin-script.js**

#### Mejorado bindEvents() (Líneas 18-26)
Ahora captura correctamente el submit del formulario:
```javascript
bindEvents: function() {
    $('#wpai-campaign-form').on('submit', this.generateCampaign.bind(this));
    $('#wpai-generate-campaign').on('click', function(e) {
        e.preventDefault();
        $('#wpai-campaign-form').trigger('submit');
    });
    $('#wpai-prompt').on('input', this.updatePromptStats.bind(this));
    $('.wpai-example-prompt').on('click', this.loadExamplePrompt.bind(this));
    $('#wpai-posts-per-day, #wpai-duration').on('change', this.calculateTotals.bind(this));
},
```

#### Agregado Debug en generateCampaign() (Líneas 28-49)
```javascript
const formData = {
    action: 'wpai_generate_campaign',
    nonce: wpaiAdmin.nonce,
    campaign_name: $('#wpai-campaign-name').val(),
    prompt: $('#wpai-prompt').val(),
    posts_per_day: $('#wpai-posts-per-day').val(),
    duration: $('#wpai-duration').val(),
    start_date: $('#wpai-start-date').val(),
    ai_model: $('#wpai-ai-model').val() || 'gpt-4',
    image_generator: $('#wpai-image-generator').val() || 'dalle-3'
};

console.log('Enviando datos:', formData); // Debug
```

#### Mejorado handleGenerateSuccess() (Líneas 91-106)
Ahora tiene mejor manejo de errores y debugging:
```javascript
handleGenerateSuccess: function(response) {
    console.log('Respuesta del servidor:', response); // Debug
    this.hideLoading();

    if (response.success) {
        this.showNotification('success', response.data.message);
        
        // Redirigir al dashboard de la campaña después de un breve delay
        setTimeout(() => {
            window.location.href = `admin.php?page=wp-ai-content&campaign_id=${response.data.campaign_id}`;
        }, 1500);
    } else {
        const errorMsg = response.data && response.data.message 
            ? response.data.message 
            : 'Error al generar campaña';
        this.showNotification('error', errorMsg);
        console.error('Error del servidor:', response);
    }
},
```

## 📦 Archivos Modificados

1. ✅ `wp-ai-content-scheduler.php` - Agregados handlers AJAX
2. ✅ `includes/class-content-generator.php` - Corregido create_campaign y get_campaign_stats
3. ✅ `assets/js/admin-script.js` - Mejorado manejo de formulario y debugging

## 🧪 Cómo Probar

### 1. Instalar Plugin Actualizado
```bash
1. Descargar wp-ai-content-scheduler.zip (29 KB)
2. En WordPress: Plugins → Añadir nuevo → Subir plugin
3. Seleccionar el archivo ZIP y activar
```

### 2. Verificar Configuración
```bash
1. Ir a: AI Content → Configuración
2. Verificar que la API key de OpenAI esté configurada
3. Guardar cambios
```

### 3. Probar Generación de Contenido
```bash
1. Ir a: AI Content → Campañas
2. Llenar el formulario:
   - Nombre de campaña: "Prueba AJAX"
   - Prompt: "Crea 3 posts sobre programación en JavaScript para principiantes"
   - Posts por día: 1
   - Duración: 3 días
3. Clic en "🚀 Generar Contenido"
4. Abrir la consola del navegador (F12)
5. Verificar:
   ✅ Console muestra: "Enviando datos: {...}"
   ✅ Console muestra: "Respuesta del servidor: {...}"
   ✅ Aparece notificación de éxito
   ✅ Redirige a la página de campaña
```

### 4. Verificar en Consola de WordPress (Opcional)
Si hay errores, revisar en:
```bash
# Activar debug en wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);

# Ver logs
tail -f wp-content/debug.log
```

## 🔍 Debugging

Si aún hay problemas, revisar:

### 1. Consola del Navegador (F12)
```javascript
// Debe mostrar:
Enviando datos: {action: "wpai_generate_campaign", nonce: "...", prompt: "...", ...}
Respuesta del servidor: {success: true, data: {...}}
```

### 2. Red / Network (F12 → Network → XHR)
```http
POST /wp-admin/admin-ajax.php
Status: 200 OK
Response: {"success":true,"data":{"message":"...","campaign_id":1,"total_posts":3}}
```

### 3. Errores Comunes

#### Error: "Nonce verification failed"
**Solución:** Recargar la página para obtener un nuevo nonce

#### Error: "No tienes permisos suficientes"
**Solución:** Asegurarse de estar logueado como administrador

#### Error: "API key no configurada"
**Solución:** Ir a Configuración y guardar la API key de OpenAI

#### Error: "Error al parsear plan editorial"
**Solución:** La respuesta de OpenAI no está en formato JSON válido

## 📊 Resumen Técnico

| Componente | Cambios | Líneas Modificadas |
|------------|---------|-------------------|
| **Plugin Principal** | Handlers AJAX agregados | +100 líneas |
| **Content Generator** | Stats mejorado, campaign_name corregido | ~50 líneas |
| **JavaScript** | Submit corregido, debugging agregado | ~30 líneas |
| **Total** | 3 archivos | ~180 líneas |

## ✅ Estado Final

- ✅ Handlers AJAX registrados correctamente
- ✅ Validación de permisos y nonce
- ✅ Manejo robusto de errores
- ✅ Debugging habilitado en consola
- ✅ Formato de respuesta correcto
- ✅ Formulario captura submit correctamente
- ✅ ZIP regenerado (29 KB)

## 🚀 Próximos Pasos

Después de instalar esta versión:

1. **Probar generación básica** con un prompt simple
2. **Verificar API de OpenAI** funciona correctamente
3. **Revisar progreso** de campañas en tiempo real
4. **Testear calendario** con posts programados
5. **Validar publicación** automática de posts

---

**Nota:** Si encuentras más problemas, abre la consola del navegador (F12) antes de hacer clic en "Generar Contenido" y comparte los mensajes que aparezcan.
