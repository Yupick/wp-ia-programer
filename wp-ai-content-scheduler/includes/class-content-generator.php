<?php
/**
 * Generador de Contenido con IA
 * 
 * Clase principal que gestiona la generación de contenido usando APIs de IA
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Content_Generator {
    
    private $ai_connector;
    private $image_generator;
    private $seo_manager;
    private $scheduler;
    
    public function __construct() {
        $this->ai_connector = new WPAI_AI_Connector();
        $this->image_generator = new WPAI_Image_Generator();
        $this->seo_manager = new WPAI_SEO_Manager();
        $this->scheduler = new WPAI_Scheduler();
    }
    
    /**
     * Generar campaña completa basada en un prompt
     * 
     * @param string $prompt Prompt del usuario
     * @param array $settings Configuraciones de la campaña
     * @return array Resultado de la generación
     */
    public function generate_campaign($prompt, $settings = array()) {
        try {
            error_log('WPAI: ========== INICIO GENERACIÓN CAMPAÑA ==========');
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('WPAI: Prompt recibido: ' . substr($prompt, 0, 200) . '...');
                error_log('WPAI: Settings: ' . print_r($settings, true));
            }
            
            // 1. Parsear el prompt para extraer información
            $parser = new WPAI_Prompt_Parser();
            $parsed_data = $parser->parse($prompt);
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('WPAI: Datos parseados: ' . print_r($parsed_data, true));
            }
            
            // 2. Generar plan editorial con IA
            $editorial_plan = $this->generate_editorial_plan($parsed_data, $settings);
            error_log('WPAI: Plan editorial generado con ' . count($editorial_plan['posts']) . ' posts');
            
            // 3. Crear campaña en la base de datos
            $campaign_id = $this->create_campaign($prompt, $editorial_plan, $settings);
            error_log('WPAI: Campaña creada con ID: ' . $campaign_id);
            
            // 4. Generar todos los posts inmediatamente
            $total_planned   = count($editorial_plan['posts']);
            $generated_count = $this->generate_all_posts_now($campaign_id, $editorial_plan, $settings);

            // 5. Actualizar estado según resultado real
            if ($generated_count === 0) {
                $final_status = 'failed';
            } elseif ($generated_count < $total_planned) {
                $final_status = 'partial';
            } else {
                $final_status = 'completed';
            }

            global $wpdb;
            $table = $wpdb->prefix . 'ai_content_campaigns';
            $wpdb->update(
                $table,
                array('status' => $final_status),
                array('id' => $campaign_id)
            );

            error_log('WPAI: ========== FIN GENERACIÓN CAMPAÑA ========== Estado: ' . $final_status);

            $success = ($generated_count > 0);
            return array(
                'success'         => $success,
                'campaign_id'     => $campaign_id,
                'total_posts'     => $total_planned,
                'generated_posts' => $generated_count,
                'status'          => $final_status,
                'message'         => $success
                    ? sprintf(
                        __('¡Campaña creada! %d/%d posts generados y programados.', 'wp-ai-content-scheduler'),
                        $generated_count,
                        $total_planned
                    )
                    : __('No se pudo generar ningún post. Revisa tu clave de API y los logs.', 'wp-ai-content-scheduler'),
                'error'           => $success ? null : __('Generación fallida.', 'wp-ai-content-scheduler'),
            );
            
        } catch (Exception $e) {
            error_log('WPAI: ERROR en generate_campaign: ' . $e->getMessage());
            // Marcar campaña como fallida si ya fue creada
            if (!empty($campaign_id)) {
                global $wpdb;
                $table = $wpdb->prefix . 'ai_content_campaigns';
                $wpdb->update(
                    $table,
                    array(
                        'status'    => 'failed',
                        'settings'  => json_encode(array('error' => $e->getMessage())),
                    ),
                    array('id' => $campaign_id)
                );
            }
            return array(
                'success' => false,
                'error'   => $e->getMessage(),
            );
        }
    }

    /**
     * Simular una campaña sin insertar posts en WordPress.
     *
     * @param string $prompt
     * @param array $settings
     * @return array
     */
    public function preview_campaign($prompt, $settings = array()) {
        // 1) Parsear prompt
        $parser = new WPAI_Prompt_Parser();
        $parsed_data = $parser->parse($prompt);

        // 2) Generar plan editorial (sin persistencia)
        $editorial_plan = $this->generate_editorial_plan($parsed_data, $settings);
        $posts = isset($editorial_plan['posts']) && is_array($editorial_plan['posts'])
            ? $editorial_plan['posts']
            : array();

        // 3) Calcular calendario
        $schedule = $this->calculate_publishing_schedule($settings, count($posts));

        // 4) Construir vista previa compacta
        $preview_posts = array();
        foreach ($posts as $index => $post_plan) {
            $description = isset($post_plan['description']) ? (string) $post_plan['description'] : '';
            $excerpt = $description;
            if (function_exists('wp_trim_words')) {
                $excerpt = wp_trim_words(wp_strip_all_tags($description), 40, '...');
            }

            $preview_posts[] = array(
                'index' => $index + 1,
                'title' => isset($post_plan['title']) ? (string) $post_plan['title'] : __('Sin título', 'wp-ai-content-scheduler'),
                'description' => $description,
                'excerpt' => $excerpt,
                'keywords' => isset($post_plan['keywords']) && is_array($post_plan['keywords']) ? $post_plan['keywords'] : array(),
                'category' => isset($post_plan['category']) ? (string) $post_plan['category'] : '',
                'image_prompt' => isset($post_plan['image_prompt']) ? (string) $post_plan['image_prompt'] : '',
                'scheduled_date' => isset($schedule[$index]) ? $schedule[$index] : null,
            );
        }

        return array(
            'total_posts' => count($preview_posts),
            'schedule' => $schedule,
            'posts' => $preview_posts,
            'meta' => array(
                'posts_per_day' => isset($settings['posts_per_day']) ? intval($settings['posts_per_day']) : 0,
                'duration' => isset($settings['duration']) ? intval($settings['duration']) : 0,
                'start_date' => isset($settings['start_date']) ? (string) $settings['start_date'] : date('Y-m-d'),
            ),
        );
    }

    /**
     * Calcular fechas de publicación basado en días seleccionados
     * 
     * @param array $settings Configuraciones (publishing_days, publishing_times, start_date, posts_per_day)
     * @param int $total_posts Total de posts a generar
     * @return array Array de fechas/horarios ordenados
     */
    public function calculate_publishing_schedule($settings, $total_posts) {
        $schedule = array();
        $start_date = isset($settings['start_date']) ? $settings['start_date'] : date('Y-m-d');
        $posts_per_day = isset($settings['posts_per_day']) ? intval($settings['posts_per_day']) : 2;
        
        // Mapeo de nombres de días en inglés a número PHP (0=Domingo, 1=Lunes, etc.)
        $day_map = array(
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
            'sunday' => 0
        );
        
        // Si se proporcionaron días específicos, usar solo esos
        if (!empty($settings['publishing_days']) && is_array($settings['publishing_days'])) {
            $selected_days = $settings['publishing_days'];
            $publishing_times = isset($settings['publishing_times']) ? $settings['publishing_times'] : array();
            $duration = isset($settings['duration']) ? max(1, intval($settings['duration'])) : 30;
            
            error_log('WPAI: Usando días específicos: ' . implode(', ', $selected_days));
            
            $current_date = strtotime($start_date);
            $posts_added = 0;
            // Respetar ventana de duración para no publicar fuera del rango pedido.
            $end_date = strtotime('+' . ($duration - 1) . ' day', $current_date);
            $max_iterations = max($duration, 1); // Evitar loops infinitos
            $iterations = 0;
            
            while ($posts_added < $total_posts && $iterations < $max_iterations && $current_date <= $end_date) {
                $iterations++;
                // date('l') devuelve nombre en inglés (Monday, Tuesday...)
                $day_key = strtolower(date('l', $current_date));
                
                // Si este día está seleccionado
                if (in_array($day_key, $selected_days)) {
                    // Agregar múltiples posts por día si es necesario
                    for ($i = 0; $i < $posts_per_day && $posts_added < $total_posts; $i++) {
                        $time = isset($publishing_times[$day_key]) ? $publishing_times[$day_key] : '09:00';
                        $scheduled_time = date('Y-m-d', $current_date) . ' ' . $time . ':00';
                        
                        $schedule[] = $scheduled_time;
                        $posts_added++;
                    }
                }
                
                $current_date = strtotime('+1 day', $current_date);
            }
            
            error_log('WPAI: Calculados ' . count($schedule) . ' horarios de publicación');
            return $schedule;
        }
        
        // Si NO se proporcionaron días específicos, usar distribución normal por duración
        else {
            error_log('WPAI: Sin días específicos, distribuyendo por duración');
            
            $duration = isset($settings['duration']) ? intval($settings['duration']) : 30;
            $current_date = strtotime($start_date);
            
            for ($i = 0; $i < $total_posts; $i++) {
                $day_offset = intval($i / $posts_per_day);
                
                if ($day_offset >= $duration) {
                    break;
                }
                
                $post_date = strtotime('+' . $day_offset . ' days', $current_date);
                $time_offset = ($i % $posts_per_day) * 6; // Distribuir posts cada 6 horas
                $post_hour = 8 + $time_offset; // Comenzar a las 8 AM
                
                $scheduled_time = date('Y-m-d', $post_date) . ' ' . str_pad($post_hour, 2, '0', STR_PAD_LEFT) . ':00:00';
                $schedule[] = $scheduled_time;
            }
            
            return $schedule;
        }
    }
    
    /**
     * Generar plan editorial con IA
     * 
     * @param array $parsed_data Datos parseados del prompt
     * @param array $settings Configuraciones
     * @return array Plan editorial
     */
    private function generate_editorial_plan($parsed_data, $settings) {
        $posts_per_day = isset($settings['posts_per_day']) ? $settings['posts_per_day'] : 2;
        $duration = isset($settings['duration']) ? $settings['duration'] : 30;
        $requested_posts = $posts_per_day * $duration;
        // Limitar para evitar respuestas gigantes e incompletas
        $max_posts = min($requested_posts, 40);

        $prompt = $this->build_editorial_plan_prompt($parsed_data, $settings, $max_posts);
        
        $response = $this->ai_connector->generate_completion($prompt, array(
            'temperature' => 0.5,
            'max_tokens' => 7000
        ));
        
        // Parsear la respuesta de IA en estructura de datos
        return $this->parse_editorial_plan($response);
    }
    
    /**
     * Construir prompt para plan editorial
     */
    private function build_editorial_plan_prompt($data, $settings, $max_posts) {
        $posts_per_day = isset($settings['posts_per_day']) ? $settings['posts_per_day'] : 2;
        $duration = isset($settings['duration']) ? $settings['duration'] : 30;
        
        $topics_string = implode(', ', $data['topics']);
        
        return sprintf(
            "Eres un experto en marketing de contenidos. Crea un plan editorial detallado con las siguientes especificaciones.
DEVUELVE ÚNICAMENTE JSON VÁLIDO, sin texto adicional, sin comentarios, sin markdown y sin bloques ```.
No incluyas explicaciones. Usa comillas dobles estrictas en todas las claves/valores de texto. No uses comas finales.
Genera como máximo %d posts (MAX_POSTS). Si la duración excede ese máximo, incluye solo los primeros posts en orden cronológico y omite el resto.

Temas: %s
Posts por día: %d
Duración: %d días
Total de posts solicitados: %d
MAX_POSTS: %d

Para cada post, proporciona:
1. Título atractivo y optimizado para SEO
2. Breve descripción del contenido (2-3 líneas)
3. 3-5 palabras clave principales
4. Categoría principal
5. Descripción de imagen a generar

Formato JSON (ejemplo de estructura, devuelve sólo el objeto JSON final):
{
    \"posts\": [
        {
            \"day\": 1,
            \"time\": \"09:00\",
            \"title\": \"Título del post\",
            \"description\": \"Descripción breve\",
            \"keywords\": [\"palabra1\", \"palabra2\"],
            \"category\": \"Categoría\",
            \"image_prompt\": \"Descripción de la imagen\"
        }
    ]
}",
            $max_posts,
            $topics_string,
            $posts_per_day,
            $duration,
            $posts_per_day * $duration,
            $max_posts,
            $max_posts
        );
    }
    
    /**
     * Parsear plan editorial desde respuesta de IA
     */
    private function parse_editorial_plan($response) {
        // Limpiar respuesta de caracteres problemáticos comunes
        $response = $this->clean_json_response($response);
        
        // 1) Intento directo
        $json_data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
            error_log('WPAI: JSON parseado exitosamente (intento directo)');
            return $json_data;
        }
        $error1 = json_last_error_msg();

        // 1.b) Si viene en estructura tipo OpenAI {choices:[{message:{content}}]}, extraer content
        $array_try = json_decode($response, true);
        if (is_array($array_try) && isset($array_try['choices'][0]['message']['content'])) {
            $content = $array_try['choices'][0]['message']['content'];
            $content = $this->clean_json_response($content);
            $json_data = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
                error_log('WPAI: JSON parseado exitosamente (desde OpenAI structure)');
                return $json_data;
            }
            // Reusar heurísticas con el content
            $response = $content;
        }

        // 2) Intentar extraer bloque ```json ... ``` o ``` ... ```
        if (preg_match('/```(?:json)?\s*(.*?)\s*```/is', $response, $m)) {
            $candidate = trim($m[1]);
            $candidate = $this->clean_json_response($candidate);
            $json_data = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
                error_log('WPAI: JSON parseado exitosamente (desde bloque markdown)');
                return $json_data;
            }
        }

        // 3) Heurística simple: recortar desde la primera { hasta la última }
        $first = strpos($response, '{');
        $last  = strrpos($response, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $candidate = substr($response, $first, $last - $first + 1);
            $candidate = $this->clean_json_response($candidate);
            $json_data = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
                error_log('WPAI: JSON parseado exitosamente (extracción { })');
                return $json_data;
            }
        }

        // 4) Limpieza de comas finales antes de cierres } o ] y reintento
        $clean = preg_replace('/,\s*([}\]])/', '$1', $response);
        if ($clean !== $response) {
            $clean = $this->clean_json_response($clean);
            $json_data = json_decode($clean, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
                error_log('WPAI: JSON parseado exitosamente (limpieza de comas)');
                return $json_data;
            }
        }

        // 5) Intentar balancear llaves y corchetes si faltan cierres
        $balanced = $clean;
        $brace_diff = substr_count($balanced, '{') - substr_count($balanced, '}');
        if ($brace_diff > 0) {
            $balanced .= str_repeat('}', $brace_diff);
        }
        $bracket_diff = substr_count($balanced, '[') - substr_count($balanced, ']');
        if ($bracket_diff > 0) {
            $balanced .= str_repeat(']', $bracket_diff);
        }
        if ($balanced !== $clean) {
            $balanced = $this->clean_json_response($balanced);
            $json_data = json_decode($balanced, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
                error_log('WPAI: JSON parseado exitosamente (balanceo de llaves)');
                return $json_data;
            }
        }

        // Log detallado para diagnóstico
        $snippet = substr($response, 0, 1000);
        $tail = substr($response, -1000);
        $error_msg = 'WPAI parse_editorial_plan FALLO. Error inicial: ' . $error1 . 
                     ' | Longitud: ' . strlen($response) . 
                     ' | Llaves: {=' . substr_count($response, '{') . ' }=' . substr_count($response, '}') .
                     ' | Corchetes: [=' . substr_count($response, '[') . ' ]=' . substr_count($response, ']');
        error_log($error_msg);
        error_log('WPAI HEAD(1000): ' . $snippet);
        error_log('WPAI TAIL(1000): ' . $tail);

        // Guardar en archivo para debugging completo
        $upload_dir = wp_upload_dir();
        if (!empty($upload_dir['basedir'])) {
            $log_path = trailingslashit($upload_dir['basedir']) . 'wpai-debug.log';
            $log_entry = "\n[WPAI parse_editorial_plan FALLO] " . date('c') . "\n" .
                        $error_msg . "\n" .
                        "RESPUESTA COMPLETA:\n" . $response . "\n" .
                        "---END---\n\n";
            @file_put_contents($log_path, $log_entry, FILE_APPEND);
        }

        throw new Exception('Error al parsear respuesta de IA. El formato del JSON no es válido. Revisa wp-content/uploads/wpai-debug.log para más detalles.');
    }
    
    /**
     * Limpiar respuesta JSON de caracteres problemáticos
     */
    private function clean_json_response($response) {
        // Reemplazar comillas tipográficas por comillas normales
        $response = str_replace(
            array("\xe2\x80\x9c", "\xe2\x80\x9d", "\xe2\x80\x98", "\xe2\x80\x99"),
            array('"', '"', "'", "'"),
            $response
        );
        
        // Eliminar BOM (Byte Order Mark) si existe
        $response = preg_replace('/^\xEF\xBB\xBF/', '', $response);
        
        // Eliminar espacios invisibles y caracteres de control excepto \n, \r, \t
        $response = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $response);
        
        // Trim general
        $response = trim($response);
        
        return $response;
    }
    
    /**
     * Crear campaña en base de datos
     */
    private function create_campaign($prompt, $editorial_plan, $settings) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ai_content_campaigns';
        
        $campaign_name = isset($settings['campaign_name']) && !empty($settings['campaign_name']) 
            ? $settings['campaign_name'] 
            : 'Campaña ' . date('Y-m-d H:i');
        
        $wpdb->insert($table, array(
            'campaign_name' => $campaign_name,
            'prompt' => $prompt,
            'status' => 'generating',
            'total_posts' => count($editorial_plan['posts']),
            'posts_generated' => 0,
            'posts_published' => 0,
            'start_date' => isset($settings['start_date']) ? $settings['start_date'] : date('Y-m-d'),
            'created_at' => current_time('mysql')
        ));
        
        return $wpdb->insert_id;
    }
    
    /**
     * Programar generación de contenido
     */
    private function schedule_content_generation($campaign_id, $editorial_plan) {
        // Usar WP Cron o Action Scheduler para procesar posts de forma asíncrona
        wp_schedule_single_event(time() + 10, 'wpai_process_campaign', array($campaign_id, $editorial_plan));
    }
    
    /**
     * Generar todos los posts inmediatamente
     * 
     * @param int $campaign_id ID de la campaña
     * @param array $editorial_plan Plan editorial
     * @param array $settings Configuración de la campaña
     * @return int Número de posts generados exitosamente
     */
    private function generate_all_posts_now($campaign_id, $editorial_plan, $settings) {
        $generated_count = 0;
        $require_approval = isset($settings['require_approval']) ? $settings['require_approval'] : false;
        $generate_images = isset($settings['generate_images']) ? $settings['generate_images'] : true;
        
        error_log('WPAI: Iniciando generación de ' . count($editorial_plan['posts']) . ' posts para campaña #' . $campaign_id);
        error_log('WPAI: Require approval: ' . ($require_approval ? 'SI' : 'NO'));
        
        // Calcular horarios de publicación
        $schedule = $this->calculate_publishing_schedule($settings, count($editorial_plan['posts']));
        
        foreach ($editorial_plan['posts'] as $index => $post_plan) {
            try {
                // Usar horario calculado o fecha del plan
                $scheduled_date = isset($schedule[$index]) ? $schedule[$index] : date('Y-m-d H:i:s');
                
                // Preparar datos del post
                $post_data = array(
                    'title' => $post_plan['title'],
                    'description' => isset($post_plan['description']) ? $post_plan['description'] : '',
                    'keywords' => isset($post_plan['keywords']) ? $post_plan['keywords'] : array(),
                    'category' => isset($post_plan['category']) ? $post_plan['category'] : '',
                    'image_prompt' => isset($post_plan['image_prompt']) ? $post_plan['image_prompt'] : '',
                    'scheduled_date' => $scheduled_date,
                    'generate_image' => $generate_images
                );
                
                error_log('WPAI: Generando post ' . ($index + 1) . '/' . count($editorial_plan['posts']) . ': ' . $post_plan['title'] . ' para ' . $scheduled_date);
                
                // Si requiere aprobación, guardar como pendiente
                if ($require_approval) {
                    $pending_id = $this->save_post_pending_approval($campaign_id, $post_data);
                    if ($pending_id) {
                        $generated_count++;
                        error_log('WPAI: ✓ Post guardado como pendiente de aprobación. ID: ' . $pending_id);
                    }
                } else {
                    // Generar el post directamente
                    $post_id = $this->generate_single_post($post_data, $campaign_id);
                    if ($post_id) {
                        $generated_count++;
                        error_log('WPAI: ✓ Post generado exitosamente. ID: ' . $post_id);
                    }
                }
                
                // Actualizar contador en la campaña
                global $wpdb;
                $table = $wpdb->prefix . 'ai_content_campaigns';
                $wpdb->update(
                    $table,
                    array('posts_generated' => $generated_count),
                    array('id' => $campaign_id)
                );
                
                // Pequeña pausa para no saturar la API
                sleep(1);
                
            } catch (Exception $e) {
                error_log('WPAI: Error en post ' . ($index + 1) . ': ' . $e->getMessage());
            }
        }
        
        error_log('WPAI: Generación completada. ' . $generated_count . '/' . count($editorial_plan['posts']) . ' posts creados');
        
        return $generated_count;
    }
    
    /**
     * Guardar post como pendiente de aprobación
     */
    private function save_post_pending_approval($campaign_id, $post_data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ai_posts_pending';
        
        // Generar contenido del post antes de guardarlo
        $content = $this->generate_post_content($post_data);
        
        $inserted = $wpdb->insert(
            $table,
            array(
                'campaign_id' => $campaign_id,
                'title' => $post_data['title'],
                'content' => $content,
                'keywords' => is_array($post_data['keywords']) ? json_encode($post_data['keywords']) : $post_data['keywords'],
                'category' => $post_data['category'],
                'scheduled_date' => $post_data['scheduled_date'],
                'status' => 'pending',
                'created_at' => current_time('mysql')
            )
        );
        
        if ($inserted) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Generar un post individual
     * 
     * @param array $post_data Datos del post
     * @param int $campaign_id ID de la campaña
     * @return int|false ID del post creado o false en error
     */
    public function generate_single_post($post_data, $campaign_id) {
        try {
            // Asegurarse de que campaign_id está en post_data
            if (!isset($post_data['campaign_id'])) {
                $post_data['campaign_id'] = $campaign_id;
            }
            
            // 1. Generar contenido del post
            $content = $this->generate_post_content($post_data);
            
            // 2. Generar imagen (solo si está habilitado)
            $image_id = $this->generate_post_image($post_data);
            
            // 3. Generar SEO metadata
            $seo_data = $this->seo_manager->generate_seo_data(
                $post_data['title'],
                $content,
                $post_data['keywords']
            );
            
            // 4. Crear el post en WordPress
            $post_id = $this->create_wordpress_post(
                $post_data,
                $content,
                $image_id,
                $seo_data
            );
            
            // 5. Programar publicación (solo si require_approval = false)
            if ($post_id && isset($post_data['scheduled_date']) && !isset($post_data['require_approval'])) {
                $this->scheduler->schedule_post($post_id, $post_data['scheduled_date']);
            }
            
            // 6. Registrar en base de datos
            $this->register_generated_post($campaign_id, $post_id, $post_data);
            
            return $post_id;
            
        } catch (Exception $e) {
            error_log('WPAI Error generating post: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generar contenido del post con IA
     */
    private function generate_post_content($post_data) {
        $prompt = sprintf(
            "Escribe un artículo de blog completo y profesional sobre el siguiente tema:

Título: %s
Descripción: %s
Palabras clave: %s

Requisitos:
- Longitud: 800-1200 palabras
- Estructura: Introducción, 3-4 secciones principales, conclusión
- Usa encabezados HTML (h2, h3)
- Incluye listas y puntos clave
- Tono: Profesional pero accesible
- Optimizado para SEO
- Incluye llamada a la acción al final

Escribe el contenido en HTML limpio:",
            $post_data['title'],
            $post_data['description'],
            implode(', ', $post_data['keywords'])
        );
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('WPAI: === Generando contenido para post ===');
            error_log('WPAI: Título: ' . $post_data['title']);
            error_log('WPAI: Prompt (primeros 300 chars): ' . substr($prompt, 0, 300) . '...');
        }
        
        $content = $this->ai_connector->generate_completion($prompt, array(
            'temperature' => 0.7,
            'max_tokens' => 3000
        ));
        
        error_log('WPAI: Contenido generado (primeros 200 chars): ' . substr($content, 0, 200) . '...');
        
        return $content;
    }
    
    /**
     * Generar imagen para el post
     */
    private function generate_post_image($post_data) {
        // Si no debe generar imagen, retornar null
        if (!isset($post_data['generate_image']) || !$post_data['generate_image']) {
            error_log('WPAI: Generación de imagen deshabilitada para post: ' . $post_data['title']);
            return null;
        }
        
        // Si no hay keywords, retornar null
        if (empty($post_data['keywords'])) {
            error_log('WPAI: No hay keywords para generar imagen');
            return null;
        }
        
        try {
            // Obtener proveedor configurado
            $provider = get_option('wpai_image_provider', 'pollinations');
            
            $keywords = is_array($post_data['keywords']) ? 
                implode(' ', array_slice($post_data['keywords'], 0, 3)) : 
                $post_data['keywords'];
            
            error_log('WPAI: Generando imagen con proveedor: ' . $provider . ' para: ' . $keywords);
            
            $image_id = null;
            
            switch ($provider) {
                case 'pollinations':
                    $pollinations = new WPAI_Pollinations_API();
                    $image_data = $pollinations->generate_image($keywords);
                    
                    if ($image_data && isset($image_data['url'])) {
                        $image_id = $pollinations->download_and_attach_image(
                            $image_data['url'],
                            $post_data['title']
                        );
                    }
                    break;
                
                case 'huggingface':
                    $huggingface = new WPAI_HuggingFace_API();
                    $result = $huggingface->generate_image($keywords);
                    
                    if ($result && isset($result['filename'])) {
                        // La imagen ya fue guardada en uploads, crear attachment
                        $upload_dir = wp_upload_dir();
                        $image_path = $upload_dir['path'] . '/' . $result['filename'];
                        $image_url = $upload_dir['url'] . '/' . $result['filename'];
                        
                        $attachment = array(
                            'guid' => $image_url,
                            'post_mime_type' => 'image/png',
                            'post_title' => sanitize_file_name($post_data['title']),
                            'post_content' => '',
                            'post_status' => 'inherit'
                        );
                        
                        $image_id = wp_insert_attachment($attachment, $image_path);
                        
                        if (!is_wp_error($image_id)) {
                            require_once(ABSPATH . 'wp-admin/includes/image.php');
                            $attach_data = wp_generate_attachment_metadata($image_id, $image_path);
                            wp_update_attachment_metadata($image_id, $attach_data);
                        }
                    }
                    break;
                
                case 'unsplash':
                    $unsplash = new WPAI_Unsplash_API();
                    $image_data = $unsplash->search_image($keywords);
                    if ($image_data && isset($image_data['url'])) {
                        $attachment_id = $unsplash->download_and_attach_image(
                            $image_data['url'],
                            $post_data['title']
                        );
                        if (!is_wp_error($attachment_id)) {
                            $image_id = $attachment_id;
                            if (!empty($image_data['photographer'])) {
                                update_post_meta($image_id, '_wpai_image_credit', $image_data['photographer']);
                            }
                        }
                    }
                    break;
                
                default:
                    error_log('WPAI: Proveedor desconocido: ' . $provider);
                    return null;
            }
            
            if ($image_id) {
                error_log('WPAI: ✓ Imagen generada y registrada. ID: ' . $image_id . ' (Proveedor: ' . $provider . ')');
                return $image_id;
            } else {
                error_log('WPAI: ✗ No se pudo generar imagen con ' . $provider);
                return null;
            }
            
        } catch (Exception $e) {
            error_log('WPAI Error generando imagen: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener imagen de Unsplash
     */
    private function get_image_from_unsplash($keywords, $post_title) {
        if (!class_exists('WPAI_Unsplash_API')) {
            require_once plugin_dir_path(__FILE__) . 'class-unsplash-api.php';
        }
        
        $unsplash = new WPAI_Unsplash_API();
        $image_data = $unsplash->search_image($keywords);
        
        if (empty($image_data['url'])) {
            return null;
        }
        
        // Descargar e insertar imagen en la librería
        $attachment_id = $unsplash->download_and_attach_image(
            $image_data['url'],
            $post_title
        );
        
        if (is_wp_error($attachment_id)) {
            error_log('[WPAI] Error al descargar imagen de Unsplash: ' . $attachment_id->get_error_message());
            return null;
        }
        
        // Guardar metadata de Unsplash
        if (!empty($image_data['photographer'])) {
            update_post_meta(
                $attachment_id,
                '_wpai_image_credit',
                $image_data['photographer']
            );
        }
        
        if (!empty($image_data['photographer_url'])) {
            update_post_meta(
                $attachment_id,
                '_wpai_image_credit_url',
                $image_data['photographer_url']
            );
        }
        
        return $attachment_id;
    }

    
    /**
     * Crear post en WordPress
     */
    private function create_wordpress_post($post_data, $content, $image_id, $seo_data) {
        $content = $this->format_content_for_output($content);

        // Determinar estado del post según aprobación requerida
        $post_status = isset($post_data['require_approval']) && $post_data['require_approval'] ? 'draft' : 'pending';
        
        $post_args = array(
            'post_title' => $post_data['title'],
            'post_content' => $content,
            'post_status' => $post_status,
            'post_author' => get_current_user_id(),
            'post_category' => $this->get_or_create_category($post_data['category']),
            'tags_input' => $post_data['keywords'],
            'meta_input' => array(
                '_wpai_generated' => 1,
                '_wpai_campaign_id' => isset($post_data['campaign_id']) ? $post_data['campaign_id'] : 0,
                '_yoast_wpseo_title' => $seo_data['title'],
                '_yoast_wpseo_metadesc' => $seo_data['meta_description'],
                '_yoast_wpseo_focuskw' => $seo_data['focus_keyword'],
            )
        );
        
        $post_id = wp_insert_post($post_args);
        
        if ($post_id && $image_id) {
            set_post_thumbnail($post_id, $image_id);
        }
        
        error_log('WPAI: Post creado con ID ' . $post_id . ' en estado: ' . $post_status);
        
        return $post_id;
    }

    /**
     * Formatear contenido final según configuración de salida.
     *
     * @param string $content
     * @param string|null $output_format
     * @return string
     */
    public function format_content_for_output($content, $output_format = null) {
        $format = $output_format ?: get_option('wpai_content_output_format', 'html');
        if ($format !== 'gutenberg') {
            return $content;
        }

        $converted = $this->convert_html_to_gutenberg_blocks($content);
        if (empty($converted)) {
            // Fallback explícito a HTML original si la serialización falla.
            return $content;
        }

        return $converted;
    }

    /**
     * Convertir HTML básico a bloques Gutenberg serializados.
     *
     * @param string $html
     * @return string
     */
    private function convert_html_to_gutenberg_blocks($html) {
        if (empty($html) || !class_exists('DOMDocument')) {
            return '';
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML(
            '<?xml encoding="utf-8" ?><body>' . $html . '</body>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        if (!$loaded) {
            return '';
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }

        $blocks = array();
        foreach ($body->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $text = trim($node->textContent);
                if ($text !== '') {
                    $safe_text = wp_kses_post($text);
                    $blocks[] = "<!-- wp:paragraph --><p>{$safe_text}</p><!-- /wp:paragraph -->";
                }
                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tag = strtolower($node->nodeName);
            $outer_html = $dom->saveHTML($node);
            if ($outer_html === false) {
                continue;
            }
            $outer_html = trim($outer_html);

            if (in_array($tag, array('h2', 'h3', 'h4'), true)) {
                $level = intval(substr($tag, 1));
                $blocks[] = "<!-- wp:heading {\"level\":{$level}} -->{$outer_html}<!-- /wp:heading -->";
            } elseif ($tag === 'p') {
                $blocks[] = "<!-- wp:paragraph -->{$outer_html}<!-- /wp:paragraph -->";
            } elseif ($tag === 'ul') {
                $blocks[] = "<!-- wp:list -->{$outer_html}<!-- /wp:list -->";
            } elseif ($tag === 'ol') {
                $blocks[] = "<!-- wp:list {\"ordered\":true} -->{$outer_html}<!-- /wp:list -->";
            } elseif ($tag === 'img') {
                $src = $node->getAttribute('src');
                if (!empty($src)) {
                    $caption = $node->getAttribute('alt');
                    $safe_src = esc_url_raw($src);
                    $safe_caption = esc_html($caption);
                    $figure = '<figure class="wp-block-image"><img src="' . esc_attr($safe_src) . '" alt="' . esc_attr($safe_caption) . '" /></figure>';
                    $blocks[] = "<!-- wp:image -->{$figure}<!-- /wp:image -->";
                }
            } else {
                // Fallback de bloques no mapeados a bloque HTML crudo.
                $safe_html = wp_kses_post($outer_html);
                $blocks[] = "<!-- wp:html -->{$safe_html}<!-- /wp:html -->";
            }
        }

        return trim(implode("\n\n", $blocks));
    }
    
    /**
     * Obtener o crear categoría
     */
    private function get_or_create_category($category_name) {
        $category = get_term_by('name', $category_name, 'category');
        
        if (!$category) {
            $result = wp_insert_term($category_name, 'category');
            if (!is_wp_error($result)) {
                return array($result['term_id']);
            }
        }
        
        return $category ? array($category->term_id) : array();
    }
    
    /**
     * Registrar post generado
     */
    private function register_generated_post($campaign_id, $post_id, $post_data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ai_generated_posts';
        
        $wpdb->insert($table, array(
            'campaign_id' => $campaign_id,
            'post_id' => $post_id,
            'scheduled_date' => $post_data['scheduled_date'],
            'generation_status' => 'completed',
            'ai_model' => get_option('wpai_ai_model', 'gpt-4'),
            'created_at' => current_time('mysql')
        ));
    }
    
    /**
     * Obtener estadísticas de campaña
     */
    public function get_campaign_stats($campaign_id) {
        global $wpdb;
        
        $campaign_table = $wpdb->prefix . 'ai_content_campaigns';
        $posts_table = $wpdb->prefix . 'ai_generated_posts';
        $pending_table = $wpdb->prefix . 'ai_posts_pending';
        
        $campaign = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $campaign_table WHERE id = %d",
            $campaign_id
        ));
        
        if (!$campaign) {
            return null;
        }
        
        $generated_posts = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $posts_table WHERE campaign_id = %d ORDER BY scheduled_date ASC",
            $campaign_id
        ));

        $pending_posts = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $pending_table WHERE campaign_id = %d AND status = %s ORDER BY scheduled_date ASC",
            $campaign_id,
            'pending'
        ));

        $posts = array();

        foreach ($generated_posts as $generated_post) {
            $title = '';
            if (!empty($generated_post->post_id)) {
                $wp_post = get_post($generated_post->post_id);
                if ($wp_post) {
                    $title = $wp_post->post_title;
                }
            }

            $posts[] = (object) array(
                'post_id' => intval($generated_post->post_id),
                'scheduled_date' => $generated_post->scheduled_date,
                'title' => $title,
                'source' => 'generated',
            );
        }

        foreach ($pending_posts as $pending_post) {
            $posts[] = (object) array(
                'post_id' => 0,
                'scheduled_date' => $pending_post->scheduled_date,
                'title' => $pending_post->title,
                'source' => 'pending',
            );
        }

        usort($posts, function($a, $b) {
            return strcmp((string) $a->scheduled_date, (string) $b->scheduled_date);
        });
        
        $posts_generated = intval($campaign->posts_generated);
        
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
            'posts_generated' => $posts_generated,
            'posts_published' => (int) $posts_published,
            'recent_posts' => array_slice($posts, 0, 10)
        );
    }
}
