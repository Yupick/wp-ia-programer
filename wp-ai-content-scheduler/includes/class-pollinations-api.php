<?php
/**
 * Clase para integración con Pollinations.ai API
 * API COMPLETAMENTE GRATUITA - Sin registro, sin API Key, sin límites
 */
class WPAI_Pollinations_API {
    
    private $api_endpoint = 'https://image.pollinations.ai/prompt/';
    
    /**
     * Generar imagen basada en prompt
     * 
     * @param string $prompt - Descripción de la imagen a generar
     * @param array $params - Parámetros adicionales
     * @return array|false - URL de imagen y metadata
     */
    public function generate_image($prompt, $params = []) {
        if (empty($prompt)) {
            error_log('[WPAI Pollinations] Prompt vacío');
            return false;
        }
        
        // Limpiar y preparar el prompt
        $clean_prompt = sanitize_text_field($prompt);
        
        // Parámetros por defecto
        $default_params = [
            'width' => 1024,
            'height' => 768,
            'seed' => rand(1, 999999),
            'model' => 'flux',  // flux, turbo, flux-realism
            'nologo' => 'true'
        ];
        
        $image_params = array_merge($default_params, $params);
        
        // Construir URL con prompt codificado
        $encoded_prompt = urlencode($clean_prompt);
        $url = $this->api_endpoint . $encoded_prompt;
        
        // Añadir parámetros query
        $url = add_query_arg([
            'width' => $image_params['width'],
            'height' => $image_params['height'],
            'seed' => $image_params['seed'],
            'model' => $image_params['model'],
            'nologo' => $image_params['nologo']
        ], $url);
        
        error_log('[WPAI Pollinations] Generando imagen: ' . $url);
        
        return [
            'url' => $url,
            'thumb' => $url,  // La misma URL
            'alt' => $clean_prompt,
            'prompt' => $clean_prompt,
            'generator' => 'Pollinations.ai',
            'generator_url' => 'https://pollinations.ai'
        ];
    }
    
    /**
     * Descargar y guardar imagen en la librería de WordPress
     * 
     * @param string $image_url - URL de la imagen
     * @param string $post_title - Título del post para el nombre de archivo
     * @return int|WP_Error - ID del attachment o error
     */
    public function download_and_attach_image($image_url, $post_title = '') {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        $image_url = esc_url_raw($image_url);
        
        error_log('[WPAI Pollinations] Descargando imagen desde: ' . $image_url);
        
        // Descargar la imagen con timeout largo (la generación puede tardar)
        $tmp = download_url($image_url, 600);
        
        if (is_wp_error($tmp)) {
            error_log('[WPAI Pollinations] Error descargando: ' . $tmp->get_error_message());
            return $tmp;
        }
        
        // Determinar tipo de archivo
        $file_array = [
            'name' => !empty($post_title) ? 
                sanitize_file_name($post_title . '-ai-generated.jpg') : 
                'pollinations-' . time() . '.jpg',
            'tmp_name' => $tmp
        ];
        
        // Cargar la imagen a la librería
        $attachment_id = media_handle_sideload($file_array, 0);
        
        // Eliminar archivo temporal si falla
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            error_log('[WPAI Pollinations] Error procesando imagen: ' . $attachment_id->get_error_message());
            return $attachment_id;
        }
        
        error_log('[WPAI Pollinations] Imagen guardada con ID: ' . $attachment_id);
        
        return $attachment_id;
    }
}
