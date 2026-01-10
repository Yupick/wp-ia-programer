<?php
/**
 * Metabox para generación de imágenes en editor de posts
 * 
 * Permite a usuarios generar imágenes automáticamente usando Unsplash
 * o un prompt personalizado mientras editan posts
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Image_Generator_Metabox {
    
    public function __construct() {
        add_action('add_meta_boxes', array($this, 'add_metabox'));
        add_action('wp_ajax_wpai_generate_post_image', array($this, 'ajax_generate_image'));
    }
    
    /**
     * Agregar metabox al editor de posts
     */
    public function add_metabox() {
        // Disponible para todos los posts
        add_meta_box(
            'wpai-image-generator',
            __('🖼️ Generar Imagen con IA', 'wp-ai-content-scheduler'),
            array($this, 'render_metabox'),
            'post',
            'normal',
            'high'
        );
    }
    
    /**
     * Renderizar metabox
     */
    public function render_metabox($post) {
        wp_nonce_field('wpai_generate_image_nonce', 'wpai_image_nonce');
        
        $current_title = get_the_title($post->ID);
        $current_image = get_post_thumbnail_id($post->ID);
        $provider = get_option('wpai_image_provider', 'pollinations');
        
        // Enqueue CSS
        wp_enqueue_style(
            'wpai-metabox-css',
            WPAI_PLUGIN_URL . 'assets/css/metabox.css',
            array(),
            WPAI_VERSION
        );
        
        // Asegurar jQuery en el editor de posts
        wp_enqueue_script('jquery');
        
        // No encolamos admin-script.js en el editor para evitar errores de consola
        
        ?>
        <div id="wpai-metabox" class="wpai-metabox">
            <!-- Sección de Generación -->
            <div class="wpai-section">
                <h3><?php _e('Generar Nueva Imagen', 'wp-ai-content-scheduler'); ?></h3>
                <p class="wpai-provider-info">
                    <?php printf(
                        __('Proveedor actual: <strong>%s</strong> | <a href="%s">Cambiar</a>', 'wp-ai-content-scheduler'),
                        ucfirst($provider),
                        admin_url('admin.php?page=wpai-settings#image-provider')
                    ); ?>
                </p>
                
                <!-- Prompt Personalizado -->
                <div class="wpai-form-group">
                    <label for="wpai-image-prompt"><?php _e('Descripcion personalizada (opcional)', 'wp-ai-content-scheduler'); ?></label>
                    <input 
                        type="text" 
                        id="wpai-image-prompt" 
                        class="widefat" 
                        placeholder="<?php _e('Ej: un gato durmiendo en el sofa', 'wp-ai-content-scheduler'); ?>"
                    />
                    <small><?php _e('Si dejas vacio, usara el titulo del post', 'wp-ai-content-scheduler'); ?></small>
                </div>
                
                <!-- Botones de Acción -->
                <div class="wpai-buttons">
                    <button 
                        id="wpai-btn-generate-image" 
                        class="button button-primary wpai-button"
                        data-action="generate"
                    >
                        <?php _e('🎨 Generar Imagen', 'wp-ai-content-scheduler'); ?>
                    </button>
                </div>
                
                <!-- Indicador de Carga -->
                <div id="wpai-loading" class="wpai-loading" style="display: none;">
                    <div class="wpai-spinner"></div>
                    <p><?php _e('Generando imagen...', 'wp-ai-content-scheduler'); ?></p>
                </div>
                
                <!-- Mensaje de Estado -->
                <div id="wpai-message" class="wpai-message"></div>
            </div>
            
            <!-- Vista Previa de Imagen Generada -->
            <div id="wpai-image-preview-section" class="wpai-section" style="display: none;">
                <h3><?php _e('Vista Previa de Imagen Generada', 'wp-ai-content-scheduler'); ?></h3>
                <div id="wpai-image-preview" class="wpai-image-preview"></div>
                
                <div class="wpai-preview-buttons">
                    <button 
                        id="wpai-btn-accept-image" 
                        class="button button-primary"
                    >
                        ✅ <?php _e('Aceptar como Destacada', 'wp-ai-content-scheduler'); ?>
                    </button>
                    <button 
                        id="wpai-btn-cancel-image" 
                        class="button"
                    >
                        ❌ <?php _e('Cancelar', 'wp-ai-content-scheduler'); ?>
                    </button>
                </div>
                
                <div id="wpai-image-meta" class="wpai-image-meta"></div>
            </div>
        </div>
        <script>
            // Esperar a que jQuery esté listo antes de iniciar
            if (typeof jQuery === 'undefined') {
                console.error('WPAI Metabox: jQuery no está disponible');
            } else {
                jQuery(document).ready(function($) {
                    console.log('WPAI Metabox: jQuery ready');
                    let generatedImageId = null;
                    const postId = <?php echo absint($post->ID); ?>;
                    const ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
                    
                    // Delegated events (so clicks survive Gutenberg re-renders)
                    $(document).on('click', '#wpai-btn-generate-image', function(e) {
                        e.preventDefault();
                        console.log('WPAI Metabox: generate click');
                        generateImage();
                    });
                    
                    $(document).on('click', '#wpai-btn-accept-image', function(e) {
                        e.preventDefault();
                        console.log('WPAI Metabox: accept click');
                        setFeaturedImage();
                    });
                    
                    $(document).on('click', '#wpai-btn-cancel-image', function(e) {
                        e.preventDefault();
                        console.log('WPAI Metabox: cancel click');
                        cancelImage();
                    });
                    
                    function generateImage() {
                        const prompt = $('#wpai-image-prompt').val();
                        
                        $('#wpai-loading').addClass('active');
                        $('#wpai-btn-generate-image').prop('disabled', true);
                        hideMessage();
                        
                        console.log('WPAI Metabox: sending AJAX to', ajaxurl);
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                action: 'wpai_generate_post_image',
                                nonce: '<?php echo wp_create_nonce('wpai_generate_image_nonce'); ?>',
                                post_id: postId,
                            prompt: prompt
                        },
                        success: function(response) {
                            console.log('WPAI Metabox: AJAX success', response);
                            if (response.success) {
                                generatedImageId = response.data.image_id;
                                
                                // Mostrar vista previa
                                $('#wpai-image-preview').html(
                                    '<img src="' + response.data.image_url + '" alt="Generated Image" />'
                                );
                                
                                // Mostrar informacion de fuente
                                let metaHTML = '<p class="wpai-source">';
                                if (response.data.source) {
                                    metaHTML += '<strong><?php _e('Fuente:', 'wp-ai-content-scheduler'); ?></strong> ' + response.data.source;
                                }
                                if (response.data.source_url) {
                                    metaHTML += ' (<a href="' + response.data.source_url + '" target="_blank"><?php _e('Ver mas', 'wp-ai-content-scheduler'); ?></a>)';
                                }
                                metaHTML += '</p>';
                                $('#wpai-image-meta').html(metaHTML);
                                
                                // Mostrar seccion de vista previa
                                $('#wpai-image-preview-section').slideDown();
                                
                                showMessage('<?php _e('Imagen generada exitosamente', 'wp-ai-content-scheduler'); ?>', 'success');
                            } else {
                                console.warn('WPAI Metabox: server error', response);
                                showMessage(response.data.message || '<?php _e('Error desconocido', 'wp-ai-content-scheduler'); ?>', 'error');
                            }
                        },
                        error: function() {
                            console.error('WPAI Metabox: AJAX error');
                            showMessage('<?php _e('Error de conexion con el servidor', 'wp-ai-content-scheduler'); ?>', 'error');
                        },
                        complete: function() {
                            console.log('WPAI Metabox: AJAX complete');
                            $('#wpai-loading').removeClass('active');
                            $('#wpai-btn-generate-image').prop('disabled', false);
                        }
                    });
                }
                
                function setFeaturedImage() {
                    if (!generatedImageId) {
                        showMessage('<?php _e('No hay imagen para aceptar', 'wp-ai-content-scheduler'); ?>', 'error');
                        return;
                    }
                    
                    // Asignar imagen destacada
                    $.post(ajaxurl, {
                        action: 'set-post-thumbnail',
                        post_id: postId,
                        thumbnail_id: generatedImageId,
                        _ajax_nonce: '<?php echo wp_create_nonce('set-post-thumbnail'); ?>'
                    }, function() {
                        showMessage('<?php _e('Imagen asignada como destacada', 'wp-ai-content-scheduler'); ?>', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    });
                }
                
                function cancelImage() {
                    $('#wpai-image-preview-section').slideUp();
                    $('#wpai-image-prompt').val('');
                    hideMessage();
                    generatedImageId = null;
                }
                
                function showMessage(msg, type) {
                    console.log('WPAI Metabox: showMessage', type, msg);
                    $('#wpai-message')
                        .removeClass('success error')
                        .addClass(type)
                        .text(msg)
                        .addClass('active');
                }
                
                function hideMessage() {
                    $('#wpai-message')
                        .removeClass('success error active')
                        .text('');
                }
                });
            }
        </script>
        <?php
    }
    
    /**
     * AJAX handler para generar imagen
     */
    public function ajax_generate_image() {
        check_ajax_referer('wpai_generate_image_nonce', 'nonce');
        
        $post_id = absint($_POST['post_id'] ?? 0);
        $prompt = sanitize_text_field($_POST['prompt'] ?? '');
        
        if (!$post_id || !current_user_can('edit_post', $post_id)) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos para editar este post.', 'wp-ai-content-scheduler')
            ));
            return;
        }
        
        try {
            // Obtener proveedor de imagenes configurado
            $provider = get_option('wpai_image_provider', 'pollinations');
            
            // Si hay prompt personalizado, usarlo; si no, extraer del titulo
            $search_query = $prompt;
            if (!$search_query) {
                $title = get_the_title($post_id);
                $search_query = !empty($title) ? $title : 'landscape photography';
            }
            
            error_log('[WPAI] Generando imagen para post #' . $post_id . ' con query: ' . $search_query . ' usando: ' . $provider);
            
            $image_id = null;
            $source = '';
            $source_url = '';
            
            switch ($provider) {
                case 'pollinations':
                    if (!class_exists('WPAI_Pollinations_API')) {
                        require_once WPAI_PLUGIN_DIR . 'includes/class-pollinations-api.php';
                    }
                    
                    $pollinations = new WPAI_Pollinations_API();
                    
                    // Traduccion basica si hay caracteres en espanol
                    $prompt_en = $search_query;
                    if (preg_match('/[áéíóúñü]/i', $search_query)) {
                        $translations = array(
                            'paisaje' => 'landscape',
                            'ciudad' => 'city',
                            'naturaleza' => 'nature',
                            'tecnologia' => 'technology',
                            'negocio' => 'business',
                            'comida' => 'food',
                            'personas' => 'people',
                            'animales' => 'animals'
                        );
                        $prompt_en = str_ireplace(array_keys($translations), array_values($translations), $search_query);
                    }
                    
                    $image_data = $pollinations->generate_image($prompt_en, array(
                        'width' => 1200,
                        'height' => 800,
                        'model' => 'flux'
                    ));
                    
                    if ($image_data && isset($image_data['url'])) {
                        $image_id = $pollinations->download_and_attach_image($image_data['url'], get_the_title($post_id));
                        $source = 'Generated by AI - Pollinations.ai';
                        $source_url = 'https://pollinations.ai';
                    }
                    break;
                
                case 'huggingface':
                    if (!class_exists('WPAI_HuggingFace_API')) {
                        require_once WPAI_PLUGIN_DIR . 'includes/class-huggingface-api.php';
                    }
                    
                    $huggingface = new WPAI_HuggingFace_API();
                    $result = $huggingface->generate_image($search_query);
                    
                    if ($result && isset($result['filename'])) {
                        $upload_dir = wp_upload_dir();
                        $image_path = $upload_dir['path'] . '/' . $result['filename'];
                        $image_url = $upload_dir['url'] . '/' . $result['filename'];
                        
                        // Crear attachment
                        $attachment = array(
                            'post_mime_type' => 'image/png',
                            'post_title' => get_the_title($post_id),
                            'post_content' => '',
                            'post_status' => 'inherit'
                        );
                        
                        $image_id = wp_insert_attachment($attachment, $image_path, $post_id);
                        $source = 'Generated by AI - HuggingFace';
                        $source_url = 'https://huggingface.co';
                    }
                    break;
                
                case 'unsplash':
                    if (!class_exists('WPAI_Unsplash_API')) {
                        require_once WPAI_PLUGIN_DIR . 'includes/class-unsplash-api.php';
                    }
                    
                    $unsplash = new WPAI_Unsplash_API();
                    $image_data = $unsplash->search_and_download($search_query);
                    
                    if ($image_data && isset($image_data['id'])) {
                        $image_id = $image_data['id'];
                        $source = isset($image_data['photographer']) ? 'Photo by ' . $image_data['photographer'] . ' on Unsplash' : 'Unsplash';
                        $source_url = 'https://unsplash.com';
                    }
                    break;
                
                default:
                    wp_send_json_error(array(
                        'message' => __('Proveedor de imagenes no valido', 'wp-ai-content-scheduler')
                    ));
                    return;
            }
            
            if (is_wp_error($image_id)) {
                wp_send_json_error(array(
                    'message' => __('Error al descargar la imagen: ', 'wp-ai-content-scheduler') . $image_id->get_error_message()
                ));
                return;
            }
            
            if ($image_id) {
                // Guardar metadatos
                update_post_meta($image_id, 'wpai_source', $source);
                update_post_meta($image_id, 'wpai_source_url', $source_url);
                update_post_meta($image_id, 'wpai_generator', $provider);
                
                // Obtener URL de la imagen
                $image_url = wp_get_attachment_url($image_id);
                
                wp_send_json_success(array(
                    'image_id' => $image_id,
                    'image_url' => $image_url,
                    'source_url' => $source_url,
                    'source' => $source
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('No se pudo generar la imagen. Intenta con un prompt diferente.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            error_log('WPAI Image Generation Error: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => __('Error: ', 'wp-ai-content-scheduler') . $e->getMessage()
            ));
        }
    }
}
