<?php
/**
 * Settings Page
 * 
 * Página de configuración del plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Settings {
    
    /**
     * Renderizar página de configuración
     */
    public static function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes.', 'wp-ai-content-scheduler'));
        }
        
        // Guardar configuración
        if (isset($_POST['wpai_save_settings'])) {
            check_admin_referer('wpai-settings-save', 'wpai-settings-nonce');
            self::save_settings();
            echo '<div class="notice notice-success"><p>' . __('Configuración guardada.', 'wp-ai-content-scheduler') . '</p></div>';
        }
        
        ?>
        <div class="wrap wpai-container">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('wpai-settings-save', 'wpai-settings-nonce'); ?>
                
                <?php self::render_api_settings(); ?>
                <?php self::render_seo_settings(); ?>
                <?php self::render_advanced_settings(); ?>
                
                <p class="submit">
                    <button type="submit" name="wpai_save_settings" class="wpai-button wpai-button-large">
                        💾 <?php _e('Guardar Configuración', 'wp-ai-content-scheduler'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * Renderizar configuración de API
     */
    private static function render_api_settings() {
        ?>
        <div class="wpai-panel">
            <h2><?php _e('🔑 Configuración de APIs', 'wp-ai-content-scheduler'); ?></h2>
            
            <div class="wpai-form-group">
                <label for="wpai-ai-provider" class="wpai-form-label">
                    <?php _e('Proveedor de IA', 'wp-ai-content-scheduler'); ?>
                </label>
                <select id="wpai-ai-provider" name="wpai_ai_provider" class="wpai-form-select">
                    <option value="openai" <?php selected(get_option('wpai_ai_provider', 'openai'), 'openai'); ?>>
                        OpenAI (requiere crédito)
                    </option>
                    <option value="groq" <?php selected(get_option('wpai_ai_provider', 'openai'), 'groq'); ?>>
                        Groq (GRATIS - Recomendado)
                    </option>
                </select>
                <span class="wpai-form-help">
                    <?php _e('Groq ofrece modelos rápidos y gratuitos (Llama 3, Mixtral)', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>

            
            
            <div class="wpai-form-group" id="wpai-openai-settings">
                <label for="wpai-openai-key" class="wpai-form-label">
                    <?php _e('API Key de OpenAI', 'wp-ai-content-scheduler'); ?>
                </label>
                <input type="password" 
                       id="wpai-openai-key" 
                       name="wpai_openai_api_key" 
                       class="wpai-form-input"
                       value="<?php echo esc_attr(get_option('wpai_openai_api_key', '')); ?>">
                <span class="wpai-form-help">
                    <?php _e('Obtén tu API key en', 'wp-ai-content-scheduler'); ?> 
                    <a href="https://platform.openai.com/api-keys" target="_blank" style="color: #667eea; text-decoration: none; font-weight: bold;">
                        platform.openai.com/api-keys
                    </a>
                    <?php _e('(se abrirá en una nueva pestaña)', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>
            
                <div class="wpai-form-group wpai-hidden" id="wpai-groq-settings">
                    <label for="wpai-groq-key" class="wpai-form-label">
                        <?php _e('API Key de Groq (GRATIS)', 'wp-ai-content-scheduler'); ?>
                    </label>
                    <input type="password" 
                           id="wpai-groq-key" 
                           name="wpai_groq_api_key" 
                           class="wpai-form-input"
                           value="<?php echo esc_attr(get_option('wpai_groq_api_key', '')); ?>">
                    <span class="wpai-form-help">
                        <?php _e('Obtén tu API key GRATIS en', 'wp-ai-content-scheduler'); ?> 
                        <a href="https://console.groq.com/keys" target="_blank" style="color: #667eea; text-decoration: none; font-weight: bold;">
                            console.groq.com/keys
                        </a>
                        <?php _e('(completamente gratis, sin tarjeta de crédito)', 'wp-ai-content-scheduler'); ?>
                    </span>
                </div>
            
            <div class="wpai-form-group">
                <label for="wpai-ai-model" class="wpai-form-label">
                    <?php _e('🤖 Modelo de IA por Defecto', 'wp-ai-content-scheduler'); ?>
                </label>
                <select id="wpai-ai-model" name="wpai_ai_model" class="wpai-form-select">
                    <?php 
                    $current_model = get_option('wpai_ai_model', '');
                    $models = WPAI_AI_Connector::get_available_models();
                    if (empty($current_model) && !empty($models)) {
                        $current_model = key($models);
                    }
                    foreach ($models as $key => $label): 
                    ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($current_model, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="wpai-form-help" id="wpai-model-help">
                    <?php _e('La lista se obtiene según el proveedor seleccionado y tu API Key (cuando aplica).', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>
            
            <div class="wpai-form-group">
                <label for="wpai-image-provider" class="wpai-form-label">
                    <?php _e('🎨 Proveedor de Imágenes', 'wp-ai-content-scheduler'); ?>
                </label>
                <select id="wpai-image-provider" name="wpai_image_provider" class="wpai-form-select">
                    <option value="pollinations" <?php selected(get_option('wpai_image_provider'), 'pollinations'); ?>>
                        🆓 Pollinations.ai (Generación con IA - GRATIS, sin API Key)
                    </option>
                    <option value="huggingface" <?php selected(get_option('wpai_image_provider'), 'huggingface'); ?>>
                        🆓 Hugging Face (Stable Diffusion - GRATIS, sin API Key)
                    </option>
                    <option value="unsplash" <?php selected(get_option('wpai_image_provider'), 'unsplash'); ?>>
                        📸 Unsplash (Fotos reales - requiere API Key gratis)
                    </option>
                    <option value="dall-e-3" <?php selected(get_option('wpai_image_provider'), 'dall-e-3'); ?>>
                        🎨 DALL-E 3 (OpenAI - requiere API Key pagada)
                    </option>
                    <option value="picsum" <?php selected(get_option('wpai_image_provider'), 'picsum'); ?>>
                        🖼️ Picsum (placeholder aleatorio - sin API Key)
                    </option>
                </select>
                <span class="wpai-form-help">
                    <?php _e('Selecciona el proveedor para generar o buscar imágenes. Pollinations y Hugging Face usan IA generativa sin configuración.', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>
            
            <div class="wpai-form-group wpai-hidden" id="wpai-unsplash-settings">
                <label for="wpai-unsplash-key" class="wpai-form-label">
                    <?php _e('API Key de Unsplash', 'wp-ai-content-scheduler'); ?>
                </label>
                <input type="text" 
                       id="wpai-unsplash-key" 
                       name="wpai_unsplash_api_key" 
                       class="wpai-form-input"
                       value="<?php echo esc_attr(get_option('wpai_unsplash_api_key', '')); ?>">
                <span class="wpai-form-help">
                    <?php _e('Obtén tu Access Key GRATIS en', 'wp-ai-content-scheduler'); ?> 
                    <a href="https://unsplash.com/oauth/applications" target="_blank" style="color: #667eea; text-decoration: none; font-weight: bold;">
                        unsplash.com/oauth/applications
                    </a>
                    <?php _e('(solo necesario si usas Unsplash)', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>
        </div>
        <?php
    }
    
    /**
     * Renderizar configuración de SEO
     */
    private static function render_seo_settings() {
        ?>
        <div class="wpai-panel">
            <h2><?php _e('🔍 Configuración de SEO', 'wp-ai-content-scheduler'); ?></h2>
            
            <div class="wpai-form-group">
                <label>
                    <input type="checkbox" 
                           name="wpai_auto_seo" 
                           value="1" 
                           <?php checked(get_option('wpai_auto_seo', '1'), '1'); ?>>
                    <?php _e('Generar meta descripciones automáticamente', 'wp-ai-content-scheduler'); ?>
                </label>
            </div>
            
            <div class="wpai-form-group">
                <label>
                    <input type="checkbox" 
                           name="wpai_auto_keywords" 
                           value="1" 
                           <?php checked(get_option('wpai_auto_keywords', '1'), '1'); ?>>
                    <?php _e('Extraer y asignar keywords relevantes', 'wp-ai-content-scheduler'); ?>
                </label>
            </div>
            
            <div class="wpai-form-group">
                <label>
                    <input type="checkbox" 
                           name="wpai_ai_create_categories" 
                           value="1" 
                           <?php checked(get_option('wpai_ai_create_categories', '0'), '1'); ?>>
                    <?php _e('Permitir que la IA cree nuevas categorías automáticamente', 'wp-ai-content-scheduler'); ?>
                </label>
                <small style="display: block; margin-top: 5px; color: #666;">
                    <?php _e('Si está deshabilitado, usará solo la categoría predeterminada configurada en Configuración Avanzada.', 'wp-ai-content-scheduler'); ?>
                </small>
            </div>
            
            <div class="wpai-form-group">
                <label>
                    <input type="checkbox" 
                           name="wpai_optimize_slugs" 
                           value="1" 
                           <?php checked(get_option('wpai_optimize_slugs', '1'), '1'); ?>>
                    <?php _e('Optimizar slugs de URL', 'wp-ai-content-scheduler'); ?>
                </label>
            </div>
        </div>
        <?php
    }
    
    /**
     * Renderizar configuración avanzada
     */
    private static function render_advanced_settings() {
        ?>
        <div class="wpai-panel">
            <h2><?php _e('⚙️ Configuración Avanzada', 'wp-ai-content-scheduler'); ?></h2>
            
            <div class="wpai-form-group">
                <label for="wpai-default-category" class="wpai-form-label">
                    <?php _e('Categoría por Defecto', 'wp-ai-content-scheduler'); ?>
                </label>
                <?php 
                wp_dropdown_categories(array(
                    'name' => 'wpai_default_category',
                    'id' => 'wpai-default-category',
                    'class' => 'wpai-form-select',
                    'selected' => get_option('wpai_default_category', 1),
                    'show_option_none' => __('Ninguna', 'wp-ai-content-scheduler'),
                    'option_none_value' => 0
                ));
                ?>
            </div>

            <div class="wpai-form-group">
                <label for="wpai-content-output-format" class="wpai-form-label">
                    <?php _e('Formato de salida del contenido', 'wp-ai-content-scheduler'); ?>
                </label>
                <select id="wpai-content-output-format" name="wpai_content_output_format" class="wpai-form-select">
                    <option value="html" <?php selected(get_option('wpai_content_output_format', 'html'), 'html'); ?>>
                        <?php _e('HTML clásico', 'wp-ai-content-scheduler'); ?>
                    </option>
                    <option value="gutenberg" <?php selected(get_option('wpai_content_output_format', 'html'), 'gutenberg'); ?>>
                        <?php _e('Bloques Gutenberg (con fallback a HTML)', 'wp-ai-content-scheduler'); ?>
                    </option>
                </select>
                <span class="wpai-form-help">
                    <?php _e('El modo Gutenberg serializa bloques básicos al crear borradores/posts. Si falla, conserva HTML.', 'wp-ai-content-scheduler'); ?>
                </span>
            </div>
            
            <div class="wpai-form-group">
                <label for="wpai-max-retries" class="wpai-form-label">
                    <?php _e('Máximo de Reintentos en Errores', 'wp-ai-content-scheduler'); ?>
                </label>
                <input type="number" 
                       id="wpai-max-retries" 
                       name="wpai_max_retries" 
                       class="wpai-form-input"
                       value="<?php echo esc_attr(get_option('wpai_max_retries', '3')); ?>"
                       min="1"
                       max="10">
            </div>
        </div>
        <?php
    }
    
    /**
     * Guardar configuración
     */
    private static function save_settings() {
        $settings = array(
            'wpai_openai_api_key',
            'wpai_groq_api_key',
            'wpai_ai_provider',
            'wpai_image_provider',
            'wpai_unsplash_api_key',
            'wpai_ai_model',
            'wpai_auto_seo',
            'wpai_auto_keywords',
            'wpai_ai_create_categories',
            'wpai_optimize_slugs',
            'wpai_default_category',
            'wpai_max_retries',
            'wpai_content_output_format'
        );
        
        foreach ($settings as $setting) {
            if (isset($_POST[$setting])) {
                update_option($setting, sanitize_text_field($_POST[$setting]));
            } else {
                // Para checkboxes
                update_option($setting, '0');
            }
        }
    }
}
