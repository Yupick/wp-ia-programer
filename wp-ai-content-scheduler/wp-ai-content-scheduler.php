<?php
/**
 * Plugin Name: WP AI Content Scheduler
 * Plugin URI: https://github.com/tu-usuario/wp-ai-content-scheduler
 * Description: Genera, programa y publica contenido automáticamente usando Inteligencia Artificial
 * Version: 1.7.1
 * Author: Cristian Saqueta Melo
 * Author URI: https://nightslayer.com.ar
 * License: GPL v2 or later
 * Text Domain: wp-ai-content-scheduler
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

// Si se accede directamente, abortar
if (!defined('ABSPATH')) {
    exit;
}

// Constantes del plugin
define('WPAI_VERSION', '1.7.1');
define('WPAI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPAI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPAI_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Clase principal del plugin
 */
class WP_AI_Content_Scheduler {
    
    /**
     * Instancia única del plugin (Singleton)
     */
    private static $instance = null;

    /**
     * Construir firma estable para validar que la campaña se genere desde la última preview.
     */
    private function build_preview_signature($prompt, $settings) {
        $normalized = array(
            'campaign_name' => isset($settings['campaign_name']) ? (string) $settings['campaign_name'] : '',
            'prompt' => (string) $prompt,
            'posts_per_day' => isset($settings['posts_per_day']) ? intval($settings['posts_per_day']) : 0,
            'duration' => isset($settings['duration']) ? intval($settings['duration']) : 0,
            'start_date' => isset($settings['start_date']) ? (string) $settings['start_date'] : '',
            'publishing_days' => isset($settings['publishing_days']) && is_array($settings['publishing_days'])
                ? array_values($settings['publishing_days'])
                : array(),
            'publishing_times' => isset($settings['publishing_times']) && is_array($settings['publishing_times'])
                ? $settings['publishing_times']
                : array(),
            'require_approval' => isset($settings['require_approval']) ? intval($settings['require_approval']) : 0,
            'generate_images' => isset($settings['generate_images']) ? intval($settings['generate_images']) : 0,
            'ai_model' => isset($settings['ai_model']) ? (string) $settings['ai_model'] : '',
        );

        return hash('sha256', wp_json_encode($normalized));
    }
    
    /**
     * Obtener instancia del plugin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->setup_database();
    }
    
    /**
     * Cargar dependencias del plugin
     */
    private function load_dependencies() {
        // Core classes
        require_once WPAI_PLUGIN_DIR . 'includes/class-content-generator.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-ai-connector.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-prompt-parser.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-seo-manager.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-image-generator.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-unsplash-api.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-pollinations-api.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-huggingface-api.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-scheduler.php';
        require_once WPAI_PLUGIN_DIR . 'includes/class-db-manager.php';
        
        // Admin classes
        if (is_admin()) {
            require_once WPAI_PLUGIN_DIR . 'admin/class-admin-page.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-calendar-view.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-settings.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-image-generator-metabox.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-image-generator-page.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-text-generator-page.php';
            require_once WPAI_PLUGIN_DIR . 'admin/class-diagnostic-page.php';
        }
    }
    
    /**
     * Definir hooks del admin
     */
    private function define_admin_hooks() {
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
            add_action('admin_init', array($this, 'register_settings'));
            
            // Inicializar metabox de generador de imágenes
            new WPAI_Image_Generator_Metabox();
            
            // Inicializar página de generador de imágenes
            new WPAI_Image_Generator_Page();

            // Inicializar página de generador de texto
            new WPAI_Text_Generator_Page();
            
            // AJAX handlers
            add_action('wp_ajax_wpai_generate_campaign', array($this, 'ajax_generate_campaign'));
            add_action('wp_ajax_wpai_preview_campaign', array($this, 'ajax_preview_campaign'));
            add_action('wp_ajax_wpai_get_campaign_progress', array($this, 'ajax_get_campaign_progress'));
            add_action('wp_ajax_wpai_delete_campaign', array($this, 'ajax_delete_campaign'));
            add_action('wp_ajax_wpai_pause_campaign', array($this, 'ajax_pause_campaign'));
            add_action('wp_ajax_wpai_resume_campaign', array($this, 'ajax_resume_campaign'));
            add_action('wp_ajax_wpai_approve_pending_post', array($this, 'ajax_approve_pending_post'));
            add_action('wp_ajax_wpai_reject_pending_post', array($this, 'ajax_reject_pending_post'));
            add_action('wp_ajax_wpai_delete_pending_post', array($this, 'ajax_delete_pending_post'));
            add_action('wp_ajax_wpai_edit_pending_post', array($this, 'ajax_edit_pending_post'));
            add_action('wp_ajax_wpai_get_pending_posts', array($this, 'ajax_get_pending_posts'));
            add_action('wp_ajax_wpai_get_available_models', array($this, 'ajax_get_available_models'));
        }
    }
    
    /**
     * Definir hooks públicos
     */
    private function define_public_hooks() {
        add_action('init', array($this, 'register_post_types'));
        add_action('wpai_publish_scheduled_post', array($this, 'publish_scheduled_post'), 10, 1);
    }
    
    /**
     * Configurar base de datos
     */
    private function setup_database() {
        WPAI_DB_Manager::create_tables();
    }
    
    /**
     * Agregar menú de administración
     */
    public function add_admin_menu() {
        add_menu_page(
            __('AI Content Scheduler', 'wp-ai-content-scheduler'),
            __('AI Content', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-content',
            array('WPAI_Admin_Page', 'render_main_page'),
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'wp-ai-content',
            __('Campañas', 'wp-ai-content-scheduler'),
            __('Campañas', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-content',
            array('WPAI_Admin_Page', 'render_main_page')
        );
        
        add_submenu_page(
            'wp-ai-content',
            __('Generador de Imágenes IA', 'wp-ai-content-scheduler'),
            __('🎨 Generador de Imágenes', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-image-generator',
            array('WPAI_Image_Generator_Page', 'render_page')
        );

        add_submenu_page(
            'wp-ai-content',
            __('Generador de Texto IA', 'wp-ai-content-scheduler'),
            __('✍️ Generador de Texto', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-text-generator',
            array('WPAI_Text_Generator_Page', 'render_page')
        );
        
        add_submenu_page(
            'wp-ai-content',
            __('Posts Pendientes', 'wp-ai-content-scheduler'),
            __('📋 Posts Pendientes', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-pending-posts',
            array('WPAI_Admin_Page', 'render_pending_posts_page')
        );
        
        add_submenu_page(
            'wp-ai-content',
            __('Calendario', 'wp-ai-content-scheduler'),
            __('Calendario', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-calendar',
            array('WPAI_Calendar_View', 'render_calendar_page')
        );
        
        add_submenu_page(
            'wp-ai-content',
            __('Configuración', 'wp-ai-content-scheduler'),
            __('Configuración', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-settings',
            array('WPAI_Settings', 'render_settings_page')
        );

        add_submenu_page(
            'wp-ai-content',
            __('Diagnóstico', 'wp-ai-content-scheduler'),
            __('🔍 Diagnóstico', 'wp-ai-content-scheduler'),
            'manage_options',
            'wp-ai-diagnostic',
            array('WPAI_Diagnostic_Page', 'render_page')
        );
    }

    /**
     * Encolar assets del admin
     */
    public function enqueue_admin_assets($hook) {
        // Solo cargar en páginas del plugin
        if (strpos($hook, 'wp-ai-') === false && strpos($hook, 'toplevel_page_wp-ai-content') === false) {
            return;
        }
        
        // Enqueue jQuery si no está cargado
        wp_enqueue_script('jquery');
        
        wp_enqueue_style(
            'wpai-admin-styles',
            WPAI_PLUGIN_URL . 'assets/css/admin-styles.css',
            array(),
            WPAI_VERSION
        );
        
        wp_enqueue_script(
            'wpai-admin-script',
            WPAI_PLUGIN_URL . 'assets/js/admin-script.js',
            array('jquery'),
            WPAI_VERSION,
            true
        );
        
        // Enqueue settings page script (settings submenu slug is wp-ai-settings)
        if (strpos($hook, 'wp-ai-settings') !== false) {
            wp_enqueue_script(
                'wpai-settings-page-js',
                WPAI_PLUGIN_URL . 'assets/js/settings-page.js',
                array('jquery'),
                WPAI_VERSION,
                true
            );
            
            // Localizar script de configuración con datos necesarios
            wp_localize_script('wpai-settings-page-js', 'wpaiAdmin', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wpai-admin-nonce')
            ));
        }
        
        wp_localize_script('wpai-admin-script', 'wpaiAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpai-admin-nonce'),
            'imageProvider' => get_option('wpai_image_provider', 'pollinations'),
            'strings' => array(
                'generating' => __('Generando contenido...', 'wp-ai-content-scheduler'),
                'success' => __('¡Contenido generado exitosamente!', 'wp-ai-content-scheduler'),
                'error' => __('Error al generar contenido', 'wp-ai-content-scheduler'),
            )
        ));
    }
    
    /**
     * Registrar configuraciones
     */
    public function register_settings() {
        register_setting('wpai_settings', 'wpai_openai_api_key');
        register_setting('wpai_settings', 'wpai_ai_model');
        // wpai_image_generator eliminado — unificado en wpai_image_provider (P1.1)
        register_setting('wpai_settings', 'wpai_default_category');
        register_setting('wpai_settings', 'wpai_auto_seo');
        register_setting('wpai_settings', 'wpai_content_output_format');
    }
    
    /**
     * Registrar custom post types si es necesario
     */
    public function register_post_types() {
        // Aquí puedes registrar CPTs personalizados si los necesitas
    }
    
    /**
     * Publicar post programado
     */
    public function publish_scheduled_post($post_id) {
        wp_publish_post($post_id);
        do_action('wpai_post_published', $post_id);
    }
    
    /**
     * AJAX: Previsualizar campaña sin guardar ni publicar
     */
    public function ajax_preview_campaign() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }

        if (empty($_POST['prompt'])) {
            wp_send_json_error(array(
                'message' => __('El prompt es obligatorio.', 'wp-ai-content-scheduler')
            ));
        }

        try {
            $prompt = sanitize_textarea_field($_POST['prompt']);

            $publishing_times = isset($_POST['publishing_times']) ? $_POST['publishing_times'] : array();
            if (is_string($publishing_times)) {
                $publishing_times = json_decode(stripslashes($publishing_times), true);
            }

            $publishing_days = isset($_POST['publishing_days']) ? $_POST['publishing_days'] : array();
            if (is_string($publishing_days)) {
                $publishing_days = json_decode(stripslashes($publishing_days), true);
            }

            $posts_per_day = max(1, min(10, absint($_POST['posts_per_day'] ?? 2)));
            $duration      = max(1, min(365, absint($_POST['duration'] ?? 30)));
            $start_date    = sanitize_text_field($_POST['start_date'] ?? date('Y-m-d'));
            if (!DateTime::createFromFormat('Y-m-d', $start_date)) {
                $start_date = date('Y-m-d');
            }

            $settings = array(
                'campaign_name' => sanitize_text_field($_POST['campaign_name'] ?? ''),
                'posts_per_day' => $posts_per_day,
                'duration' => $duration,
                'start_date' => $start_date,
                'publishing_days' => is_array($publishing_days) ? $publishing_days : array(),
                'publishing_times' => is_array($publishing_times) ? $publishing_times : array(),
                'require_approval' => isset($_POST['require_approval']) ? intval($_POST['require_approval']) : 0,
                'generate_images' => isset($_POST['generate_images']) ? intval($_POST['generate_images']) : 0,
                'ai_model' => sanitize_text_field($_POST['ai_model'] ?? 'gpt-4'),
            );

            $generator = new WPAI_Content_Generator();
            $preview = $generator->preview_campaign($prompt, $settings);

            $preview_signature = $this->build_preview_signature($prompt, $settings);
            $preview_token = wp_generate_password(24, false, false) . '-' . time();
            set_transient(
                'wpai_preview_token_' . get_current_user_id(),
                array(
                    'token' => $preview_token,
                    'signature' => $preview_signature,
                    'created_at' => time(),
                ),
                15 * MINUTE_IN_SECONDS
            );

            wp_send_json_success(array(
                'message' => __('Vista previa generada correctamente.', 'wp-ai-content-scheduler'),
                'preview' => $preview,
                'preview_token' => $preview_token,
                'preview_signature' => $preview_signature,
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage(),
            ));
        }
    }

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
            
            // Parsear publishing_times JSON si viene como string
            $publishing_times = isset($_POST['publishing_times']) ? $_POST['publishing_times'] : array();
            if (is_string($publishing_times)) {
                $publishing_times = json_decode(stripslashes($publishing_times), true);
            }
            
            // Parsear publishing_days JSON si viene como string
            $publishing_days = isset($_POST['publishing_days']) ? $_POST['publishing_days'] : array();
            if (is_string($publishing_days)) {
                $publishing_days = json_decode(stripslashes($publishing_days), true);
            }
            
            // Validar y limitar rangos
            $posts_per_day = max(1, min(10, absint($_POST['posts_per_day'] ?? 2)));
            $duration      = max(1, min(365, absint($_POST['duration'] ?? 30)));
            $start_date    = sanitize_text_field($_POST['start_date'] ?? date('Y-m-d'));
            if (!DateTime::createFromFormat('Y-m-d', $start_date)) {
                $start_date = date('Y-m-d');
            }

            $settings = array(
                'campaign_name' => sanitize_text_field($_POST['campaign_name'] ?? ''),
                'posts_per_day' => $posts_per_day,
                'duration' => $duration,
                'start_date' => $start_date,
                'ai_model' => sanitize_text_field($_POST['ai_model'] ?? 'gpt-4'),
                'image_generator' => get_option('wpai_image_provider', 'pollinations'),
                'publishing_days' => $publishing_days,
                'publishing_times' => $publishing_times,
                'require_approval' => isset($_POST['require_approval']) ? intval($_POST['require_approval']) : 0,
                'generate_images' => isset($_POST['generate_images']) ? intval($_POST['generate_images']) : 0
            );

            $provided_preview_token = sanitize_text_field($_POST['preview_token'] ?? '');
            $provided_preview_signature = sanitize_text_field($_POST['preview_signature'] ?? '');
            $expected_signature = $this->build_preview_signature($prompt, $settings);
            $stored_preview = get_transient('wpai_preview_token_' . get_current_user_id());

            if (
                empty($provided_preview_token) ||
                empty($provided_preview_signature) ||
                !is_array($stored_preview) ||
                empty($stored_preview['token']) ||
                empty($stored_preview['signature']) ||
                !hash_equals((string) $stored_preview['token'], $provided_preview_token) ||
                !hash_equals((string) $stored_preview['signature'], $provided_preview_signature) ||
                !hash_equals($expected_signature, $provided_preview_signature)
            ) {
                wp_send_json_error(array(
                    'message' => __('Primero debes generar y revisar la previsualización actual antes de crear la campaña.', 'wp-ai-content-scheduler')
                ));
            }
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('WPAI AJAX: Días recibidos: ' . print_r($publishing_days, true));
                error_log('WPAI AJAX: Horarios: ' . print_r($publishing_times, true));
                error_log('WPAI AJAX: Requiere aprobación: ' . $settings['require_approval']);
                error_log('WPAI AJAX: Generar imágenes: ' . $settings['generate_images']);
            }
            
            // Generar campaña
            $generator = new WPAI_Content_Generator();
            $result = $generator->generate_campaign($prompt, $settings);
            
            if ($result['success']) {
                delete_transient('wpai_preview_token_' . get_current_user_id());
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
            $error_msg = $e->getMessage();
            
            // Detectar errores comunes y dar mensajes más claros
            if (stripos($error_msg, 'quota') !== false || stripos($error_msg, 'billing') !== false) {
                $error_msg = __('⚠️ Tu cuenta de OpenAI no tiene crédito disponible o excedió el límite.', 'wp-ai-content-scheduler') . "\n\n" .
                             __('Solución:', 'wp-ai-content-scheduler') . "\n" .
                             __('1. Ve a https://platform.openai.com/account/billing', 'wp-ai-content-scheduler') . "\n" .
                             __('2. Agrega crédito a tu cuenta', 'wp-ai-content-scheduler') . "\n" .
                             __('3. Verifica tu plan y límites de uso', 'wp-ai-content-scheduler');
            } elseif (stripos($error_msg, 'api key') !== false || stripos($error_msg, 'authentication') !== false) {
                $error_msg = __('⚠️ Error de autenticación: Verifica que tu API key sea correcta.', 'wp-ai-content-scheduler');
            } elseif (stripos($error_msg, 'model') !== false && stripos($error_msg, 'does not exist') !== false) {
                $error_msg = __('⚠️ El modelo seleccionado no está disponible en tu cuenta.', 'wp-ai-content-scheduler') . "\n" .
                             __('Ve a Configuración y selecciona "GPT-3.5 Turbo (Recomendado)"', 'wp-ai-content-scheduler');
            }
            
            wp_send_json_error(array(
                'message' => $error_msg
            ));
        }
    }
    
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
    
    /**
     * AJAX: Eliminar campaña
     */
    public function ajax_delete_campaign() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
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
            global $wpdb;

            // Eliminar posts generados asociados
            $generated_posts_table = $wpdb->prefix . 'ai_generated_posts';
            $wpdb->delete($generated_posts_table, array('campaign_id' => $campaign_id));

            // Eliminar posts pendientes asociados
            $pending_posts_table = $wpdb->prefix . 'ai_posts_pending';
            $wpdb->delete($pending_posts_table, array('campaign_id' => $campaign_id));
            
            // Eliminar campaña
            $campaigns_table = $wpdb->prefix . 'ai_content_campaigns';
            $deleted = $wpdb->delete($campaigns_table, array('id' => $campaign_id));
            
            if ($deleted) {
                wp_send_json_success(array(
                    'message' => __('Campaña eliminada exitosamente.', 'wp-ai-content-scheduler')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('No se pudo eliminar la campaña.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Pausar campaña
     */
    public function ajax_pause_campaign() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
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
            global $wpdb;
            $table = $wpdb->prefix . 'ai_content_campaigns';
            
            $updated = $wpdb->update(
                $table,
                array('status' => 'paused'),
                array('id' => $campaign_id)
            );
            
            if ($updated !== false) {
                wp_send_json_success(array(
                    'message' => __('Campaña pausada exitosamente.', 'wp-ai-content-scheduler')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('No se pudo pausar la campaña.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Reanudar campaña
     */
    public function ajax_resume_campaign() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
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
            global $wpdb;
            $table = $wpdb->prefix . 'ai_content_campaigns';
            
            $updated = $wpdb->update(
                $table,
                array('status' => 'generating'),
                array('id' => $campaign_id)
            );
            
            if ($updated !== false) {
                wp_send_json_success(array(
                    'message' => __('Campaña reanudada exitosamente.', 'wp-ai-content-scheduler')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('No se pudo reanudar la campaña.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }    
    /**
     * AJAX: Obtener posts pendientes
     */
    public function ajax_get_pending_posts() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'ai_posts_pending';
            $posts = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE status = %s ORDER BY created_at DESC", 'pending'));
            
            wp_send_json_success(array(
                'posts' => $posts,
                'count' => count($posts)
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Aprobar post pendiente
     */
    public function ajax_approve_pending_post() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }
        
        $post_id = absint($_POST['post_id'] ?? 0);
        
        if (!$post_id) {
            wp_send_json_error(array(
                'message' => __('ID de post inválido.', 'wp-ai-content-scheduler')
            ));
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'ai_posts_pending';
            
            // Obtener datos del post pendiente
            $pending_post = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $post_id
            ));
            
            if (!$pending_post) {
                wp_send_json_error(array(
                    'message' => __('Post no encontrado.', 'wp-ai-content-scheduler')
                ));
            }
            
            // Crear post en WordPress
            $generator = new WPAI_Content_Generator();
            $post_content = $generator->format_content_for_output($pending_post->content);

            $post_args = array(
                'post_title' => $pending_post->title,
                'post_content' => $post_content,
                'post_type' => 'post',
                'post_status' => 'draft',
                'post_category' => array(),
            );
            
            if (!empty($pending_post->category)) {
                $cat_id = get_cat_ID($pending_post->category);
                if ($cat_id) {
                    $post_args['post_category'] = array($cat_id);
                }
            }
            
            $wp_post_id = wp_insert_post($post_args);
            
            if ($wp_post_id) {
                // Agregar keywords como tags
                if (!empty($pending_post->keywords)) {
                    $keywords = json_decode($pending_post->keywords, true);
                    if (is_array($keywords)) {
                        wp_set_post_tags($wp_post_id, $keywords, true);
                    }
                }
                
                // Programar publicación si tiene fecha
                if ($pending_post->scheduled_date) {
                    wp_schedule_single_event(
                        strtotime($pending_post->scheduled_date),
                        'wpai_publish_scheduled_post',
                        array($wp_post_id)
                    );
                }
                
                // Marcar como aprobado
                $wpdb->update(
                    $table,
                    array('status' => 'approved'),
                    array('id' => $post_id)
                );
                
                wp_send_json_success(array(
                    'message' => __('Post aprobado y programado exitosamente.', 'wp-ai-content-scheduler'),
                    'post_id' => $wp_post_id
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Error al crear el post en WordPress.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Rechazar post pendiente
     */
    public function ajax_reject_pending_post() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }
        
        $post_id = absint($_POST['post_id'] ?? 0);
        
        if (!$post_id) {
            wp_send_json_error(array(
                'message' => __('ID de post inválido.', 'wp-ai-content-scheduler')
            ));
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'ai_posts_pending';
            
            $updated = $wpdb->update(
                $table,
                array('status' => 'rejected'),
                array('id' => $post_id)
            );
            
            if ($updated !== false) {
                wp_send_json_success(array(
                    'message' => __('Post rechazado.', 'wp-ai-content-scheduler')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Error al rechazar el post.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Eliminar post pendiente
     */
    public function ajax_delete_pending_post() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }
        
        $post_id = absint($_POST['post_id'] ?? 0);
        
        if (!$post_id) {
            wp_send_json_error(array(
                'message' => __('ID de post inválido.', 'wp-ai-content-scheduler')
            ));
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'ai_posts_pending';
            
            $deleted = $wpdb->delete($table, array('id' => $post_id));
            
            if ($deleted) {
                wp_send_json_success(array(
                    'message' => __('Post eliminado exitosamente.', 'wp-ai-content-scheduler')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Error al eliminar el post.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    /**
     * AJAX: Crear borrador de post pendiente para editar
     */
    public function ajax_edit_pending_post() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }
        
        $post_id = absint($_POST['post_id'] ?? 0);
        
        if (!$post_id) {
            wp_send_json_error(array(
                'message' => __('ID de post inválido.', 'wp-ai-content-scheduler')
            ));
        }
        
        try {
            global $wpdb;
            $table = $wpdb->prefix . 'ai_posts_pending';
            
            $pending_post = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $post_id
            ));
            
            if (!$pending_post) {
                wp_send_json_error(array(
                    'message' => __('Post no encontrado.', 'wp-ai-content-scheduler')
                ));
                return;
            }
            
            // Crear borrador en WordPress
            $generator = new WPAI_Content_Generator();
            $post_content = $generator->format_content_for_output($pending_post->content);

            $post_args = array(
                'post_title' => $pending_post->title,
                'post_content' => $post_content,
                'post_type' => 'post',
                'post_status' => 'draft',
                'post_category' => array(),
                'meta_input' => array(
                    '_wpai_pending_id' => $post_id, // Guardar referencia al post pendiente
                    '_wpai_scheduled_date' => $pending_post->scheduled_date
                )
            );
            
            if (!empty($pending_post->category)) {
                $cat_id = get_cat_ID($pending_post->category);
                if ($cat_id) {
                    $post_args['post_category'] = array($cat_id);
                }
            }
            
            $wp_post_id = wp_insert_post($post_args);
            
            if ($wp_post_id) {
                // Agregar keywords como tags
                if (!empty($pending_post->keywords)) {
                    $keywords = json_decode($pending_post->keywords, true);
                    if (is_array($keywords)) {
                        wp_set_post_tags($wp_post_id, $keywords, true);
                    }
                }
                
                // Marcar el post pendiente como "en edición"
                $wpdb->update(
                    $table,
                    array('status' => 'editing'),
                    array('id' => $post_id)
                );
                
                // Devolver URL del editor
                $edit_url = admin_url('post.php?post=' . $wp_post_id . '&action=edit');
                
                wp_send_json_success(array(
                    'message' => __('Borrador creado. Redirigiendo al editor...', 'wp-ai-content-scheduler'),
                    'post_id' => $wp_post_id,
                    'edit_url' => $edit_url
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Error al crear el borrador.', 'wp-ai-content-scheduler')
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }

    /**
     * AJAX: Obtener modelos disponibles según proveedor
     */
    public function ajax_get_available_models() {
        check_ajax_referer('wpai-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('No tienes permisos suficientes.', 'wp-ai-content-scheduler')
            ));
        }

        try {
            $provider = sanitize_text_field($_POST['provider'] ?? '');
            $api_key = sanitize_text_field($_POST['api_key'] ?? '');

            if (empty($provider)) {
                wp_send_json_error(array(
                    'message' => __('Proveedor requerido.', 'wp-ai-content-scheduler')
                ));
            }

            // Obtener modelos disponibles
            $models = WPAI_AI_Connector::get_available_models($provider, $api_key);
            $current = get_option('wpai_ai_model', '');

            wp_send_json_success(array(
                'models' => $models,
                'current' => $current
            ));

        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
}

/**
 * Hooks de activación y desactivación
 */
register_activation_hook(__FILE__, 'wpai_activate_plugin');
register_deactivation_hook(__FILE__, 'wpai_deactivate_plugin');

function wpai_activate_plugin() {
    // Cargar dependencias necesarias para activación
    require_once WPAI_PLUGIN_DIR . 'includes/class-db-manager.php';
    WPAI_DB_Manager::create_tables();
    flush_rewrite_rules();
}

function wpai_deactivate_plugin() {
    wp_clear_scheduled_hook('wpai_cron_process_queue');
    flush_rewrite_rules();
}

/**
 * Inicializar el plugin
 */
function wpai_init() {
    return WP_AI_Content_Scheduler::get_instance();
}

// Iniciar el plugin
wpai_init();
