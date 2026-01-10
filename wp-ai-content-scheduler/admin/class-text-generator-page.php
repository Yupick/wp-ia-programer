<?php
if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Text_Generator_Page {

    public function __construct() {
        add_action('wp_ajax_wpai_generate_text', array($this, 'ajax_generate_text'));
    }

    public static function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes para acceder a esta página.', 'wp-ai-content-scheduler'));
        }

        // Modelos disponibles según proveedor/config
        $models = WPAI_AI_Connector::get_available_models();
        $current_model = get_option('wpai_ai_model', key($models));

        wp_enqueue_style(
            'wpai-generator-page-css',
            WPAI_PLUGIN_URL . 'assets/css/image-generator-page.css',
            array(),
            WPAI_VERSION
        );

        wp_enqueue_script(
            'wpai-text-generator-js',
            WPAI_PLUGIN_URL . 'assets/js/text-generator-page.js',
            array('jquery'),
            WPAI_VERSION,
            true
        );

        wp_localize_script('wpai-text-generator-js', 'wpaiTextGen', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpai_text_generator_nonce'),
            'i18n' => array(
                'promptRequired' => __('Por favor escribe un prompt', 'wp-ai-content-scheduler'),
                'generating' => __('Generando texto...', 'wp-ai-content-scheduler'),
                'error' => __('Error al generar el texto', 'wp-ai-content-scheduler'),
                'success' => __('Texto generado', 'wp-ai-content-scheduler')
            )
        ));
        ?>
        <div class="wrap wpai-generator-wrap">
            <h1>
                <span class="dashicons dashicons-edit"></span>
                <?php _e('Generador de Texto IA', 'wp-ai-content-scheduler'); ?>
            </h1>

            <div class="wpai-generator-container">
                <div class="wpai-generator-sidebar">
                    <div class="wpai-card">
                        <h2><?php _e('Configuración', 'wp-ai-content-scheduler'); ?></h2>

                        <div class="wpai-form-group">
                            <label for="wpai-text-model"><?php _e('Modelo', 'wp-ai-content-scheduler'); ?></label>
                            <select id="wpai-text-model">
                                <?php foreach ($models as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($current_model, $key); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="description"><?php _e('Los modelos se cargan según el proveedor configurado en Ajustes.', 'wp-ai-content-scheduler'); ?></small>
                        </div>

                        <div class="wpai-form-group">
                            <label for="wpai-text-temperature"><?php _e('Creatividad (temperature)', 'wp-ai-content-scheduler'); ?></label>
                            <input type="range" id="wpai-text-temperature" min="0" max="1" step="0.1" value="0.7">
                        </div>

                        <button id="wpai-btn-generate-text" class="button button-primary button-hero">
                            <span class="dashicons dashicons-edit"></span>
                            <?php _e('Generar Texto', 'wp-ai-content-scheduler'); ?>
                        </button>
                    </div>
                </div>

                <div class="wpai-generator-main">
                    <div class="wpai-card">
                        <div class="wpai-form-group">
                            <label for="wpai-text-prompt"><?php _e('Prompt / Instrucción', 'wp-ai-content-scheduler'); ?></label>
                            <textarea id="wpai-text-prompt" rows="6" placeholder="<?php _e('Describe el contenido que quieres generar', 'wp-ai-content-scheduler'); ?>"></textarea>
                        </div>
                        <div class="wpai-form-group">
                            <label for="wpai-text-output"><?php _e('Resultado', 'wp-ai-content-scheduler'); ?></label>
                            <textarea id="wpai-text-output" rows="12" readonly></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX: Generar texto
     */
    public function ajax_generate_text() {
        check_ajax_referer('wpai_text_generator_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('No tienes permisos suficientes', 'wp-ai-content-scheduler')));
            return;
        }

        $prompt = sanitize_text_field($_POST['prompt'] ?? '');
        $model = sanitize_text_field($_POST['model'] ?? '');
        $temperature = floatval($_POST['temperature'] ?? 0.7);

        if (empty($prompt)) {
            wp_send_json_error(array('message' => __('El prompt es requerido', 'wp-ai-content-scheduler')));
            return;
        }

        try {
            $connector = new WPAI_AI_Connector();
            if (!empty($model)) {
                $connector->set_model($model);
            }
            $response = $connector->generate_completion($prompt, array(
                'temperature' => $temperature,
                'max_tokens' => 800
            ));
            wp_send_json_success(array('text' => $response));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }
}
