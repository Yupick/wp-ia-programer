<?php
/**
 * Generador de Imágenes
 * 
 * Genera imágenes usando DALL-E, Stable Diffusion o APIs de imágenes
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Image_Generator {
    
    private $generator_type;
    private $api_key;
    
    public function __construct() {
        $this->generator_type = get_option('wpai_image_generator', 'dalle-3');
        $this->api_key = get_option('wpai_openai_api_key', '');
    }
    
    /**
     * Generar y subir imagen
     * 
     * @param string $prompt Descripción de la imagen
     * @param string $title Título para alt text
     * @return int|null ID de attachment o null
     */
    public function generate_and_upload($prompt, $title) {
        try {
            $image_url = $this->generate_image($prompt);
            
            if ($image_url) {
                return $this->upload_image_to_media_library($image_url, $title);
            }
        } catch (Exception $e) {
            error_log('WPAI Image Generation Error: ' . $e->getMessage());
        }
        
        return null;
    }
    
    /**
     * Generar imagen según el tipo configurado
     */
    private function generate_image($prompt) {
        switch ($this->generator_type) {
            case 'dalle-3':
            case 'dalle-2':
                return $this->generate_with_dalle($prompt);
            
            case 'stable-diffusion':
                return $this->generate_with_stable_diffusion($prompt);
            
            case 'unsplash':
                return $this->get_from_unsplash($prompt);
            
            default:
                return null;
        }
    }
    
    /**
     * Generar con DALL-E
     */
    private function generate_with_dalle($prompt) {
        if (empty($this->api_key)) {
            throw new Exception('API key not configured');
        }
        
        $endpoint = 'https://api.openai.com/v1/images/generations';
        
        $body = array(
            'model' => $this->generator_type,
            'prompt' => $this->enhance_image_prompt($prompt),
            'n' => 1,
            'size' => $this->generator_type === 'dalle-3' ? '1024x1024' : '512x512',
            'quality' => 'standard'
        );
        
        $response = wp_remote_post($endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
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
        
        return $body['data'][0]['url'];
    }
    
    /**
     * Mejorar prompt de imagen
     */
    private function enhance_image_prompt($prompt) {
        // Añadir contexto para mejor calidad
        return $prompt . ', professional quality, clean composition, suitable for blog post';
    }
    
    /**
     * Generar con Stable Diffusion
     */
    private function generate_with_stable_diffusion($prompt) {
        // Implementar según API de Stable Diffusion que uses
        // Por ejemplo: DreamStudio, Replicate, etc.
        throw new Exception('Stable Diffusion not yet implemented');
    }
    
    /**
     * Obtener imagen de Unsplash (gratis)
     */
    private function get_from_unsplash($prompt) {
        $access_key = get_option('wpai_unsplash_api_key', '');
        
        if (empty($access_key)) {
            // Usar búsqueda sin API (menos confiable)
            $keywords = urlencode($prompt);
            return "https://source.unsplash.com/1200x630/?{$keywords}";
        }
        
        $endpoint = 'https://api.unsplash.com/photos/random';
        $query = array(
            'query' => $prompt,
            'orientation' => 'landscape'
        );
        
        $url = add_query_arg($query, $endpoint);
        
        $response = wp_remote_get($url, array(
            'headers' => array(
                'Authorization' => 'Client-ID ' . $access_key
            )
        ));
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        return isset($body['urls']['regular']) ? $body['urls']['regular'] : null;
    }
    
    /**
     * Subir imagen a biblioteca de medios
     */
    private function upload_image_to_media_library($image_url, $title) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        
        // Descargar imagen temporalmente
        $tmp = download_url($image_url);
        
        if (is_wp_error($tmp)) {
            return null;
        }
        
        $file_array = array(
            'name' => sanitize_file_name($title) . '.jpg',
            'tmp_name' => $tmp
        );
        
        // Subir a biblioteca de medios
        $attachment_id = media_handle_sideload($file_array, 0, $title);
        
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            return null;
        }
        
        // Establecer alt text
        update_post_meta($attachment_id, '_wp_attachment_image_alt', $title);
        
        return $attachment_id;
    }
}
