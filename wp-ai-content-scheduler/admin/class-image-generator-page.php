<?php
/**
 * Página dedicada para Generación de Imágenes con IA
 * 
 * Interfaz mejorada con historial de prompts, generación múltiple
 * y opciones de guardado avanzadas
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Image_Generator_Page {
    
    public function __construct() {
        add_action('wp_ajax_wpai_generate_images_bulk', array($this, 'ajax_generate_images_bulk'));
        add_action('wp_ajax_wpai_save_prompt_history', array($this, 'ajax_save_prompt_history'));
        add_action('wp_ajax_wpai_get_prompt_history', array($this, 'ajax_get_prompt_history'));
        add_action('wp_ajax_wpai_clear_prompt_history', array($this, 'ajax_clear_prompt_history'));
        add_action('wp_ajax_wpai_save_generated_image', array($this, 'ajax_save_generated_image'));
    }
    
    /**
     * Renderizar página
     */
    public static function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes para acceder a esta página.', 'wp-ai-content-scheduler'));
        }
        
        // Obtener proveedor configurado
        $provider = get_option('wpai_image_provider', 'pollinations');
        
        // Enqueue assets
        wp_enqueue_style(
            'wpai-generator-page-css',
            WPAI_PLUGIN_URL . 'assets/css/image-generator-page.css',
            array(),
            WPAI_VERSION
        );
        
        wp_enqueue_script(
            'wpai-generator-page-js',
            WPAI_PLUGIN_URL . 'assets/js/image-generator-page.js',
            array('jquery'),
            WPAI_VERSION,
            true
        );
        
        wp_localize_script('wpai-generator-page-js', 'wpaiGenerator', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpai_generator_nonce'),
            'provider' => $provider,
            'i18n' => array(
                'generating' => __('Generando imágenes...', 'wp-ai-content-scheduler'),
                'error' => __('Error al generar imágenes', 'wp-ai-content-scheduler'),
                'success' => __('Imágenes generadas exitosamente', 'wp-ai-content-scheduler'),
                'saved' => __('Imagen guardada en galería', 'wp-ai-content-scheduler'),
                'downloaded' => __('Imagen descargada', 'wp-ai-content-scheduler'),
                'promptRequired' => __('Por favor, escribe un prompt', 'wp-ai-content-scheduler'),
                'historyCleared' => __('Historial borrado', 'wp-ai-content-scheduler'),
                'confirmClear' => __('¿Estás seguro de que quieres borrar todo el historial?', 'wp-ai-content-scheduler'),
                'promptLossWarning' => __('Tienes un prompt escrito. Si cambias el proveedor, se perderá el texto ingresado. ¿Deseas continuar?', 'wp-ai-content-scheduler')
            )
        ));
        
        ?>
        <div class="wrap wpai-generator-wrap">
            <h1>
                <span class="dashicons dashicons-format-image"></span>
                <?php _e('Generador de Imágenes IA', 'wp-ai-content-scheduler'); ?>
            </h1>
            
            <div class="wpai-generator-info">
                <strong><?php _e('Proveedor actual:', 'wp-ai-content-scheduler'); ?></strong> 
                <?php 
                switch($provider) {
                    case 'pollinations':
                        echo '🆓 Pollinations.ai (Flux Pro)';
                        break;
                    case 'huggingface':
                        echo '🆓 Hugging Face (Stable Diffusion XL)';
                        break;
                    case 'unsplash':
                        echo '📸 Unsplash (Fotos reales)';
                        break;
                    default:
                        echo esc_html($provider);
                }
                ?>
                <a href="<?php echo admin_url('admin.php?page=wp-ai-settings#image-provider'); ?>" class="button button-small wpai-change-provider">
                    <?php _e('Cambiar Proveedor', 'wp-ai-content-scheduler'); ?>
                </a>
            </div>
            
            <div class="wpai-generator-container">
                <!-- Sidebar de controles -->
                <div class="wpai-generator-sidebar">
                    <div class="wpai-card">
                        <h2><?php _e('Configuración', 'wp-ai-content-scheduler'); ?></h2>
                        
                        <div class="wpai-form-group">
                            <label for="wpai-prompt">
                                <?php _e('Prompt / Descripción', 'wp-ai-content-scheduler'); ?>
                            </label>
                            <textarea 
                                id="wpai-prompt" 
                                rows="4"
                                placeholder="<?php _e('Describe la imagen que quieres generar. Ejemplo: modern office workspace with plants and natural light', 'wp-ai-content-scheduler'); ?>"
                            ></textarea>
                            <small class="description">
                                <?php _e('Usa descripciones en inglés para mejores resultados con IA', 'wp-ai-content-scheduler'); ?>
                            </small>
                        </div>
                        
                        <div class="wpai-form-row">
                            <div class="wpai-form-group">
                                <label for="wpai-quantity">
                                    <?php _e('Cantidad', 'wp-ai-content-scheduler'); ?>
                                </label>
                                <select id="wpai-quantity">
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                </select>
                            </div>
                            
                            <div class="wpai-form-group">
                                <label for="wpai-size">
                                    <?php _e('Tamaño', 'wp-ai-content-scheduler'); ?>
                                </label>
                                <select id="wpai-size">
                                    <option value="1024x1024">1024x1024</option>
                                    <option value="1200x800" selected>1200x800</option>
                                    <option value="1920x1080">1920x1080</option>
                                    <option value="800x1200">800x1200 (Vertical)</option>
                                </select>
                            </div>
                        </div>
                        
                        <button id="wpai-btn-generate" class="button button-primary button-hero">
                            <span class="dashicons dashicons-images-alt2"></span>
                            <?php _e('Generar Imágenes', 'wp-ai-content-scheduler'); ?>
                        </button>
                        
                        <div id="wpai-progress" class="wpai-progress">
                            <div class="wpai-progress-bar">
                                <div class="wpai-progress-fill"></div>
                            </div>
                            <p class="wpai-progress-text"></p>
                        </div>
                    </div>
                    
                    <!-- Historial de prompts -->
                    <div class="wpai-card wpai-history-card">
                        <div class="wpai-history-header">
                            <h3><?php _e('Historial de Prompts', 'wp-ai-content-scheduler'); ?></h3>
                            <button id="wpai-btn-clear-history" class="button button-small">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                        
                        <div id="wpai-history-list" class="wpai-history-list">
                            <p class="wpai-history-empty"><?php _e('No hay prompts en el historial', 'wp-ai-content-scheduler'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Área de resultados -->
                <div class="wpai-generator-main">
                    <div id="wpai-results" class="wpai-results">
                        <div class="wpai-results-empty">
                            <span class="dashicons dashicons-format-image"></span>
                            <p><?php _e('Las imágenes generadas aparecerán aquí', 'wp-ai-content-scheduler'); ?></p>
                            <small><?php _e('Escribe un prompt y haz clic en "Generar Imágenes"', 'wp-ai-content-scheduler'); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX: Generar múltiples imágenes
     */
    public function ajax_generate_images_bulk() {
        check_ajax_referer('wpai_generator_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('No tienes permisos suficientes', 'wp-ai-content-scheduler')));
            return;
        }
        
        $prompt = sanitize_text_field($_POST['prompt'] ?? '');
        $quantity = absint($_POST['quantity'] ?? 1);
        $size = sanitize_text_field($_POST['size'] ?? '1200x800');
        
        if (empty($prompt)) {
            wp_send_json_error(array('message' => __('El prompt es requerido', 'wp-ai-content-scheduler')));
            return;
        }
        
        if ($quantity < 1 || $quantity > 4) {
            $quantity = 1;
        }
        
        // Parse size
        list($width, $height) = explode('x', $size);
        $width = absint($width);
        $height = absint($height);
        
        try {
            $provider = get_option('wpai_image_provider', 'pollinations');
            $results = array();
            
            for ($i = 0; $i < $quantity; $i++) {
                $image = $this->generate_single_image($prompt, $width, $height, $provider, $i);
                if ($image) {
                    $results[] = $image; // Contiene url y thumb, sin adjuntar
                }
            }
            
            if (empty($results)) {
                wp_send_json_error(array('message' => __('No se pudo generar ninguna imagen', 'wp-ai-content-scheduler')));
                return;
            }
            
            // Guardar en historial
            $this->save_to_history($prompt, $provider, count($results));
            
            wp_send_json_success(array(
                'images' => $results,
                'total' => count($results)
            ));
            
        } catch (Exception $e) {
            error_log('WPAI Generator Error: ' . $e->getMessage());
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
    
    /**
     * Generar una sola imagen
     */
    private function generate_single_image($prompt, $width, $height, $provider, $seed = 0) {
        // Variar prompt para diversidad
        $unique_prompt = $prompt . ' [seed:' . ($seed + rand(1000, 9999)) . ']';
        
        switch ($provider) {
            case 'pollinations':
                if (!class_exists('WPAI_Pollinations_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-pollinations-api.php';
                }
                $pollinations = new WPAI_Pollinations_API();
                $image_data = $pollinations->generate_image($prompt, array(
                    'width' => $width,
                    'height' => $height,
                    'seed' => $seed + rand(1000, 9999),
                    'model' => 'flux'
                ));
                if ($image_data && isset($image_data['url'])) {
                    return array(
                        'url' => $image_data['url'],
                        'thumb' => $image_data['url'],
                        'provider' => 'pollinations'
                    );
                }
                break;

            case 'huggingface':
                if (!class_exists('WPAI_HuggingFace_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-huggingface-api.php';
                }
                $huggingface = new WPAI_HuggingFace_API();
                $result = $huggingface->generate_image($unique_prompt);
                if ($result && isset($result['url'])) {
                    return array(
                        'url' => $result['url'],
                        'thumb' => $result['url'],
                        'provider' => 'huggingface'
                    );
                }
                break;

            case 'unsplash':
                if (!class_exists('WPAI_Unsplash_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-unsplash-api.php';
                }
                $unsplash = new WPAI_Unsplash_API();
                $image_data = $unsplash->search_image($prompt);
                if ($image_data && isset($image_data['url'])) {
                    return array(
                        'url' => $image_data['url'],
                        'thumb' => $image_data['thumb'] ?? $image_data['url'],
                        'provider' => 'unsplash'
                    );
                }
                break;

            case 'picsum':
                $rand = rand(1000, 9999);
                $url = 'https://picsum.photos/seed/' . $rand . '/' . $width . '/' . $height;
                return array(
                    'url' => $url,
                    'thumb' => $url,
                    'provider' => 'picsum'
                );

            case 'dall-e-3':
                // Usar OpenAI DALL-E 3
                $api_key = get_option('wpai_openai_api_key', '');
                if (empty($api_key)) {
                    throw new Exception(__('API Key de OpenAI no configurada para DALL-E 3', 'wp-ai-content-scheduler'));
                }

                $endpoint = 'https://api.openai.com/v1/images/generations';
                $body = array(
                    'model' => 'dall-e-3',
                    'prompt' => $prompt,
                    'n' => 1,
                    'size' => '1024x1024',
                    'quality' => 'standard'
                );

                $response = wp_remote_post($endpoint, array(
                    'headers' => array(
                        'Authorization' => 'Bearer ' . $api_key,
                        'Content-Type' => 'application/json'
                    ),
                    'body' => json_encode($body),
                    'timeout' => 60
                ));

                if (is_wp_error($response)) {
                    throw new Exception($response->get_error_message());
                }

                $body = json_decode(wp_remote_retrieve_body($response), true);
                
                if (isset($body['error'])) {
                    throw new Exception($body['error']['message']);
                }

                if (isset($body['data'][0]['url'])) {
                    return array(
                        'url' => $body['data'][0]['url'],
                        'thumb' => $body['data'][0]['url'],
                        'provider' => 'dall-e-3'
                    );
                }
                break;
        }
        
        return null;
    }

    /**
     * AJAX: Guardar imagen generada en la biblioteca
     */
    public function ajax_save_generated_image() {
        check_ajax_referer('wpai_generator_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('No tienes permisos suficientes', 'wp-ai-content-scheduler')));
            return;
        }

        $image_url = esc_url_raw($_POST['url'] ?? '');
        $provider = sanitize_text_field($_POST['provider'] ?? '');
        $prompt = sanitize_text_field($_POST['prompt'] ?? '');

        if (empty($image_url)) {
            wp_send_json_error(array('message' => __('URL de imagen inválida', 'wp-ai-content-scheduler')));
            return;
        }

        try {
            $attachment_id = $this->download_and_attach($image_url, $prompt, $provider);
            if (is_wp_error($attachment_id) || !$attachment_id) {
                wp_send_json_error(array('message' => __('No se pudo guardar la imagen', 'wp-ai-content-scheduler')));
                return;
            }
            update_post_meta($attachment_id, 'wpai_generator', $provider);
            update_post_meta($attachment_id, 'wpai_prompt', $prompt);
            wp_send_json_success(array(
                'id' => $attachment_id,
                'url' => wp_get_attachment_url($attachment_id)
            ));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    /**
     * Descargar y adjuntar según proveedor
     */
    private function download_and_attach($image_url, $prompt, $provider) {
        switch ($provider) {
            case 'pollinations':
                if (!class_exists('WPAI_Pollinations_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-pollinations-api.php';
                }
                $pollinations = new WPAI_Pollinations_API();
                return $pollinations->download_and_attach_image($image_url, $prompt);

            case 'huggingface':
                if (!class_exists('WPAI_HuggingFace_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-huggingface-api.php';
                }
                $hf = new WPAI_HuggingFace_API();
                return $hf->download_and_attach_image($image_url, $prompt);

            case 'unsplash':
                if (!class_exists('WPAI_Unsplash_API')) {
                    require_once WPAI_PLUGIN_DIR . 'includes/class-unsplash-api.php';
                }
                $unsplash = new WPAI_Unsplash_API();
                return $unsplash->download_and_attach_image($image_url, $prompt);

            default:
                // Fallback genérico
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $tmp = download_url($image_url, 60);
                if (is_wp_error($tmp)) {
                    return $tmp;
                }
                $file_array = array(
                    'name' => sanitize_file_name($prompt) . '.jpg',
                    'tmp_name' => $tmp
                );
                return media_handle_sideload($file_array, 0, $prompt);
        }
    }
    
    /**
     * Guardar prompt en historial
     */
    private function save_to_history($prompt, $provider, $image_count) {
        $history = get_option('wpai_prompt_history', array());
        
        $history[] = array(
            'prompt' => $prompt,
            'provider' => $provider,
            'image_count' => $image_count,
            'timestamp' => current_time('timestamp')
        );
        
        // Mantener solo los últimos 50
        if (count($history) > 50) {
            $history = array_slice($history, -50);
        }
        
        update_option('wpai_prompt_history', $history);
    }
    
    /**
     * AJAX: Obtener historial
     */
    public function ajax_get_prompt_history() {
        check_ajax_referer('wpai_generator_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('No tienes permisos suficientes', 'wp-ai-content-scheduler')));
            return;
        }
        
        $history = get_option('wpai_prompt_history', array());
        $history = array_reverse($history); // Más recientes primero
        
        wp_send_json_success(array('history' => $history));
    }
    
    /**
     * AJAX: Limpiar historial
     */
    public function ajax_clear_prompt_history() {
        check_ajax_referer('wpai_generator_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('No tienes permisos suficientes', 'wp-ai-content-scheduler')));
            return;
        }
        
        delete_option('wpai_prompt_history');
        
        wp_send_json_success(array('message' => __('Historial borrado', 'wp-ai-content-scheduler')));
    }
}
