<?php
/**
 * Clase para integración con Hugging Face (Stable Diffusion XL público)
 * No requiere API key para modelos públicos con cuota gratuita limitada.
 */
if (!defined('ABSPATH')) {
    exit;
}

class WPAI_HuggingFace_API {
    private $api_url = 'https://api-inference.huggingface.co/models/stabilityai/stable-diffusion-xl-base-1.0';

    /**
     * Generar imagen con Stable Diffusion (HF Inference)
     * @param string $prompt
     * @param array $options
     * @return array|false
     */
    public function generate_image($prompt, $options = array()) {
        if (empty($prompt)) {
            error_log('[WPAI HF] Prompt vacío');
            return false;
        }

        $body = array(
            'inputs' => $this->translate_prompt_if_needed($prompt),
            'options' => array('wait_for_model' => true)
        );

        $response = wp_remote_post($this->api_url, array(
            'headers' => array('Content-Type' => 'application/json'),
            'body' => wp_json_encode($body),
            'timeout' => 60
        ));

        if (is_wp_error($response)) {
            error_log('[WPAI HF] Error: ' . $response->get_error_message());
            return false;
        }

        $content_type = wp_remote_retrieve_header($response, 'content-type');
        $bytes = wp_remote_retrieve_body($response);

        // Si recibimos imagen binaria
        if (strpos($content_type, 'image') !== false && !empty($bytes)) {
            $upload_dir = wp_upload_dir();
            $filename = 'hf-' . md5($prompt . time()) . '.png';
            $filepath = trailingslashit($upload_dir['path']) . $filename;
            file_put_contents($filepath, $bytes);
            return array(
                'url' => trailingslashit($upload_dir['url']) . $filename,
                'path' => $filepath,
                'filename' => $filename
            );
        }

        // Si es JSON, loguear error
        $data = json_decode($bytes, true);
        if (!empty($data['error'])) {
            error_log('[WPAI HF] API Error: ' . $data['error']);
        }
        return false;
    }

    /**
     * Descargar y adjuntar imagen a la librería
     */
    public function download_and_attach_image($image_url, $post_title = '') {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmp = download_url(esc_url_raw($image_url), 60);
        if (is_wp_error($tmp)) {
            error_log('[WPAI HF] Error descargando: ' . $tmp->get_error_message());
            return $tmp;
        }

        $file_array = array(
            'name' => (!empty($post_title) ? sanitize_file_name($post_title) : 'hf-image') . '.png',
            'tmp_name' => $tmp
        );

        $attachment_id = media_handle_sideload($file_array, 0, $post_title);
        if (is_wp_error($attachment_id)) {
            @unlink($tmp);
            error_log('[WPAI HF] Error creando attachment: ' . $attachment_id->get_error_message());
            return $attachment_id;
        }

        update_post_meta($attachment_id, '_wpai_image_provider', 'huggingface');
        return $attachment_id;
    }

    /**
     * Traducción básica si detecta español
     */
    private function translate_prompt_if_needed($prompt) {
        if (!preg_match('/[áéíóúñ]/i', $prompt)) {
            return $prompt;
        }
        $map = array(
            'paisaje' => 'landscape',
            'ciudad' => 'city',
            'persona' => 'person',
            'mujer' => 'woman',
            'hombre' => 'man',
            'niño' => 'child',
            'tecnología' => 'technology',
            'naturaleza' => 'nature',
            'futurista' => 'futuristic',
            'realista' => 'photorealistic'
        );
        return str_ireplace(array_keys($map), array_values($map), $prompt);
    }
}
