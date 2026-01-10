<?php

/**
 * Clase para integración con Unsplash API
 */
class WPAI_Unsplash_API {
    
    private $api_key = '';
    private $api_endpoint = 'https://api.unsplash.com/search/photos';
    
    public function __construct() {
        // Los usuarios deben configurar su propia API Key en settings
        // Obtener desde: https://unsplash.com/oauth/applications
        $this->api_key = get_option('wpai_unsplash_api_key', '');
        
        if (empty($this->api_key)) {
            error_log('[WPAI] No hay API Key de Unsplash configurada. Ve a Configuración del plugin.');
        }
    }
    
    /**
     * Buscar imagen en Unsplash basada en keywords
     * 
     * @param string $keywords - Palabras clave para buscar
     * @param array $params - Parámetros adicionales (orientation, color, etc)
     * @return array - URL de imagen y metadata
     */
    public function search_image($keywords, $params = []) {
        if (empty($this->api_key)) {
            error_log('[WPAI] No se puede buscar en Unsplash: API Key no configurada');
            return false;
        }
        
        if (empty($keywords)) {
            return $this->get_random_image();
        }
        
        $default_params = [
            'query' => sanitize_text_field($keywords),
            'page' => 1,
            'per_page' => 1,
            'orientation' => 'landscape'
        ];
        
        $search_params = array_merge($default_params, $params);
        
        $args = [
            'headers' => [
                'Authorization' => 'Client-ID ' . $this->api_key,
                'Accept-Version' => 'v1'
            ],
            'timeout' => 10
        ];
        
        $url = add_query_arg($search_params, $this->api_endpoint);
        error_log('[WPAI] Buscando en Unsplash: ' . $url);
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            error_log('[WPAI] Error searching Unsplash: ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // Log de respuesta para debug
        if (isset($data['errors'])) {
            error_log('[WPAI] Error de API Unsplash: ' . print_r($data['errors'], true));
            return false;
        }
        
        if (!isset($data['results']) || empty($data['results'])) {
            error_log('[WPAI] No se encontraron resultados en Unsplash para: ' . $keywords);
            return false;
        }
        
        $image = $data['results'][0];
        
        return [
            'url' => $image['urls']['regular'] ?? $image['urls']['small'],
            'thumb' => $image['urls']['thumb'],
            'alt' => $image['alt_description'] ?? 'Image from Unsplash',
            'photographer' => $image['user']['name'] ?? 'Unsplash',
            'photographer_url' => $image['user']['links']['html'] ?? 'https://unsplash.com',
            'image_id' => $image['id']
        ];
    }
    
    /**
     * Obtener imagen aleatoria cuando no hay resultados
     * 
     * @return array - Imagen aleatoria
     */
    public function get_random_image() {
        if (empty($this->api_key)) {
            error_log('[WPAI] No se puede obtener imagen aleatoria: API Key no configurada');
            return false;
        }
        
        $args = [
            'headers' => [
                'Authorization' => 'Client-ID ' . $this->api_key,
                'Accept-Version' => 'v1'
            ],
            'timeout' => 10
        ];
        
        $url = 'https://api.unsplash.com/photos/random?orientation=landscape&count=1';
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            error_log('[WPAI] Error obteniendo imagen aleatoria: ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $image = json_decode($body, true);
        
        // Log de respuesta para debug
        if (isset($image['errors'])) {
            error_log('[WPAI] Error de API Unsplash en random: ' . print_r($image['errors'], true));
            return false;
        }
        
        if (!isset($image['urls'])) {
            error_log('[WPAI] Respuesta de Unsplash sin URLs');
            return false;
        }
        
        return [
            'url' => $image['urls']['regular'] ?? $image['urls']['small'],
            'thumb' => $image['urls']['thumb'],
            'alt' => $image['alt_description'] ?? 'Random image from Unsplash',
            'photographer' => $image['user']['name'] ?? 'Unsplash',
            'photographer_url' => $image['user']['links']['html'] ?? 'https://unsplash.com',
            'image_id' => $image['id']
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
        
        // Añadir parámetros para forzar descarga en formato JPG
        $image_url = esc_url_raw($image_url);
        if (strpos($image_url, 'unsplash.com') !== false) {
            $image_url = add_query_arg([
                'fm' => 'jpg',
                'fit' => 'max',
                'w' => '1200'
            ], $image_url);
        }
        
        // Descargar la imagen con timeout más largo
        $tmp = download_url($image_url, 600);
        
        if (is_wp_error($tmp)) {
            error_log('[WPAI] Error descargando imagen desde: ' . $image_url . ' - ' . $tmp->get_error_message());
            return $tmp;
        }
        
        // Determinar tipo de archivo
        $file_array = [
            'name' => !empty($post_title) ? 
                sanitize_file_name($post_title . '.jpg') : 
                'unsplash-' . time() . '.jpg',
            'tmp_name' => $tmp
        ];
        
        // Cargar la imagen a la librería
        $attachment_id = media_handle_sideload($file_array, 0);
        
        // Eliminar archivo temporal si falla
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            error_log('[WPAI] Error procesando imagen: ' . $attachment_id->get_error_message());
            return $attachment_id;
        }
        
        return $attachment_id;
    }
}
