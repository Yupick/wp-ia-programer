<?php
/**
 * Conector de APIs de IA
 * 
 * Maneja la conexión con OpenAI, Claude y otras APIs de IA
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_AI_Connector {
    
    private $api_key;
    private $model;
    private $base_url;
        private $provider;
    
    public function __construct() {
            $this->provider = get_option('wpai_ai_provider', 'openai');
        
            // Obtener API key según el proveedor
            if ($this->provider === 'groq') {
                $this->api_key = get_option('wpai_groq_api_key', '');
            } else {
                $this->api_key = get_option('wpai_openai_api_key', '');
            }
        
        // Usar un modelo por defecto accesible
        $default_model = ($this->provider === 'groq') ? 'llama-3.1-70b-versatile' : 'gpt-3.5-turbo';
        $this->model = get_option('wpai_ai_model', $default_model);
        $this->set_base_url();
    }

    /**
     * Establecer el modelo a usar
     */
    public function set_model($model) {
        if (!empty($model)) {
            $this->model = $model;
            $this->set_base_url();
        }
    }
    
    /**
     * Establecer URL base según el modelo
     */
    private function set_base_url() {
        if ($this->provider === 'groq') {
            $this->base_url = 'https://api.groq.com/openai/v1';
        } elseif (strpos($this->model, 'claude') !== false) {
            $this->base_url = 'https://api.anthropic.com/v1';
        } else {
            $this->base_url = 'https://api.openai.com/v1';
        }
    }

    /**
     * Obtener modelo alternativo (fallback) cuando el actual no está disponible
     */
    private function get_fallback_model() {
        // Fallback según proveedor
        if ($this->provider === 'groq') {
            return 'llama-3.1-70b-versatile';
        }
        // Para OpenAI, intentar con un modelo ampliamente soportado (si el proveedor sigue activo)
        if ($this->provider === 'openai') {
            return 'gpt-3.5-turbo';
        }
        // Para otros proveedores (Claude), mantener el modelo actual sin cambiar vendor
        return $this->model;
    }
    
    /**
     * Generar completion con IA
     * 
     * @param string $prompt Prompt para la IA
     * @param array $options Opciones adicionales
     * @return string Respuesta generada
     */
    public function generate_completion($prompt, $options = array()) {
        if (empty($this->api_key)) {
            throw new Exception(__('API key no configurada', 'wp-ai-content-scheduler'));
        }
        
        $defaults = array(
            'temperature' => 0.7,
            'max_tokens' => 2000,
            'top_p' => 1,
            'frequency_penalty' => 0,
            'presence_penalty' => 0
        );
        
        $options = wp_parse_args($options, $defaults);
        
            if ($this->provider === 'groq') {
                return $this->call_groq_api($prompt, $options);
            } elseif (strpos($this->model, 'claude') !== false) {
            return $this->call_claude_api($prompt, $options);
        } else {
            // Intentar con el modelo seleccionado y hacer fallback si el modelo no existe o no hay acceso
            try {
                return $this->call_openai_api($prompt, $options);
            } catch (Exception $e) {
                $msg = $e->getMessage();
                $isModelError = (stripos($msg, 'model') !== false) &&
                                (stripos($msg, 'does not exist') !== false || stripos($msg, 'access') !== false);

                if ($isModelError) {
                    $original = $this->model;
                    $fallback = $this->get_fallback_model();
                    if ($fallback && $fallback !== $original) {
                        // Cambiar temporalmente al modelo alternativo y reintentar
                        $this->model = $fallback;
                        $this->set_base_url();
                        try {
                            return $this->call_openai_api($prompt, $options);
                        } catch (Exception $e2) {
                            // Restaurar y propagar un mensaje amigable
                            $this->model = $original;
                            $this->set_base_url();
                            throw new Exception(
                                __('El modelo seleccionado no está disponible y el intento con un modelo alternativo falló: ', 'wp-ai-content-scheduler')
                                . $e2->getMessage()
                            );
                        }
                    }
                }
                // Propagar el error original si no aplica fallback
                throw $e;
            }
        }
    }
    
    /**
     * Llamar a OpenAI API
     */
    private function call_openai_api($prompt, $options) {
        $endpoint = $this->base_url . '/chat/completions';
        
        $body = array(
            'model' => $this->model,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'Eres un experto escritor de contenido y especialista en marketing digital.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => $options['temperature'],
            'max_tokens' => $options['max_tokens'],
            'top_p' => $options['top_p'],
            'frequency_penalty' => $options['frequency_penalty'],
            'presence_penalty' => $options['presence_penalty']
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
        
        return $body['choices'][0]['message']['content'];
    }
    
    /**
     * Llamar a Claude API
     */
    private function call_claude_api($prompt, $options) {
        $endpoint = $this->base_url . '/messages';
        
        $body = array(
            'model' => $this->model,
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'max_tokens' => $options['max_tokens'],
            'temperature' => $options['temperature']
        );
        
        $response = wp_remote_post($endpoint, array(
            'headers' => array(
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01',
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
        
        return $body['content'][0]['text'];
    }
    
    /**
     * Llamar a Groq API (formato compatible con OpenAI)
     */
    private function call_groq_api($prompt, $options) {
        $endpoint = $this->base_url . '/chat/completions';
    
        $body = array(
            'model' => $this->model,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'Eres un experto escritor de contenido y especialista en marketing digital.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => $options['temperature'],
            'max_tokens' => $options['max_tokens'],
            'top_p' => $options['top_p']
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
    
        return $body['choices'][0]['message']['content'];
    }
    
    /**
     * Validar API key
     */
    public function validate_api_key() {
        try {
            $test_prompt = "Di 'ok' si puedes leer esto.";
            $response = $this->generate_completion($test_prompt, array('max_tokens' => 10));
            return !empty($response);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obtener modelos disponibles
     */
    public static function get_available_models($provider = null, $api_key = null) {
        // Usar parámetros específicos o los configurados
        if ($provider === null || $api_key === null) {
            $instance = new self();
            $provider = $provider ?? $instance->provider;
            $api_key = $api_key ?? $instance->api_key;
        }

        // Intentar recuperar dinámicamente (con caché)
        $cache_key = 'wpai_models_' . $provider;
        $cached = get_transient($cache_key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        // Si hay API key, intentar obtener dinámicamente
        if (!empty($api_key)) {
            $models = self::fetch_provider_models($provider, $api_key);
            if (!empty($models)) {
                set_transient($cache_key, $models, 12 * HOUR_IN_SECONDS);
                return $models;
            }
        }

        // Fallback por proveedor
        if ($provider === 'openai') {
            return array(
                'gpt-4o-mini' => 'GPT-4o mini (OpenAI)',
                'gpt-4o' => 'GPT-4o (OpenAI)',
                'gpt-4-turbo' => 'GPT-4 Turbo (OpenAI)',
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo (OpenAI)'
            );
        }
        // Groq por defecto
        return array(
            'llama-3.1-70b-versatile' => 'Llama 3.1 70B (Groq)',
            'llama-3.1-8b-instant' => 'Llama 3.1 8B (Groq)',
            'mixtral-8x7b-32768' => 'Mixtral 8x7B (Groq)',
            'gemma2-9b-it' => 'Gemma 2 9B (Groq)'
        );
    }

    /**
     * Consultar modelos del proveedor dinámicamente
     */
    private static function fetch_provider_models($provider, $api_key) {
        // Determinar URL base según proveedor
        if ($provider === 'groq') {
            $base_url = 'https://api.groq.com/openai/v1';
        } else {
            $base_url = 'https://api.openai.com/v1';
        }

        $models_url = trailingslashit($base_url) . 'models';
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json'
        );

        $response = wp_remote_get($models_url, array(
            'headers' => $headers,
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return array();
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body) || empty($body['data'])) {
            return array();
        }

        $models = array();
        foreach ($body['data'] as $model) {
            if (isset($model['id'])) {
                $models[$model['id']] = $model['id'] . ' (' . ucfirst($provider) . ')';
            }
        }

        return !empty($models) ? $models : array();
    }

    /**
     * Consultar modelos del proveedor (y cachear resultado)
     * @deprecated Usar get_available_models() o fetch_provider_models()
     * @return array clave=>etiqueta
     */
    private function fetch_provider_models_old() {
        $cache_key = 'wpai_models_' . $this->provider;
        $cached = get_transient($cache_key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        // Necesita API key configurada
        if (empty($this->api_key)) {
            return array();
        }

        // Endpoint de modelos (OpenAI-compatible)
        $models_url = trailingslashit($this->base_url) . 'models';
        $headers = array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json'
        );
        // Nota: Groq usa el mismo esquema OpenAI compatible: GET /models
        $response = wp_remote_get($models_url, array(
            'headers' => $headers,
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return array();
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body) || empty($body['data'])) {
            return array();
        }

        // Construir lista id=>label sencilla con los IDs reportados
        $models = array();
        foreach ($body['data'] as $m) {
            if (!empty($m['id'])) {
                $id = $m['id'];
                // Filtrar a modelos de chat típicos cuando sea posible (heurística simple)
                $models[$id] = $id;
            }
        }

        if (!empty($models)) {
            // Cachear por 12 horas
            set_transient($cache_key, $models, 12 * HOUR_IN_SECONDS);
        }
        return $models;
    }
    
    /**
     * Calcular costo estimado
     */
    public function estimate_cost($total_posts, $avg_tokens_per_post = 2000) {
        // Costos estimados por 1K tokens (Groq es GRATIS)
        $costs = array(
            'llama-3.1-70b-versatile' => 0.0,
            'llama-3.1-8b-instant' => 0.0,
            'mixtral-8x7b-32768' => 0.0,
            'gemma2-9b-it' => 0.0
        );

        $cost_per_1k = isset($costs[$this->model]) ? $costs[$this->model] : 0.0;
        $total_tokens = $total_posts * $avg_tokens_per_post;
        
        return ($total_tokens / 1000) * $cost_per_1k;
    }
}
