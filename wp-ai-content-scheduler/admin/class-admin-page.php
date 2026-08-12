<?php
/**
 * Admin Page Controller
 * 
 * Maneja la página principal del plugin en el admin
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Admin_Page {
    
    /**
     * Renderizar página principal
     */
    public static function render_main_page() {
        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes.', 'wp-ai-content-scheduler'));
        }
        
        // Obtener campañas
        global $wpdb;
        $table = $wpdb->prefix . 'ai_content_campaigns';
        $campaigns = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 10");
        
        ?>
        <div class="wrap wpai-container">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <?php self::render_create_campaign_form(); ?>
            
            <?php if ($campaigns): ?>
                <?php self::render_campaigns_list($campaigns); ?>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Renderizar formulario de creación de campaña
     */
    private static function render_create_campaign_form() {
        $image_provider = get_option('wpai_image_provider', 'pollinations');
        $provider_labels = array(
            'pollinations' => 'Pollinations.ai (IA gratis)',
            'huggingface' => 'Hugging Face (IA gratis)',
            'unsplash' => 'Unsplash (fotos reales)',
            'dall-e-3' => 'DALL-E 3 (OpenAI)',
            'picsum' => 'Picsum (placeholder)'
        );
        $provider_label = isset($provider_labels[$image_provider]) ? $provider_labels[$image_provider] : $image_provider;
        ?>
        <div class="wpai-panel">
            <h2><?php _e('📝 Nueva Campaña de Contenido', 'wp-ai-content-scheduler'); ?></h2>
            
            <form id="wpai-campaign-form" method="post">
                <?php wp_nonce_field('wpai-create-campaign', 'wpai-campaign-nonce'); ?>
                
                <div class="wpai-form-group">
                    <label for="wpai-campaign-name" class="wpai-form-label">
                        <?php _e('Nombre de la Campaña', 'wp-ai-content-scheduler'); ?>
                    </label>
                    <input type="text" 
                           id="wpai-campaign-name" 
                           name="campaign_name" 
                           class="wpai-form-input"
                           placeholder="<?php _e('Ej: Contenido Mayo 2026 - Marketing Digital', 'wp-ai-content-scheduler'); ?>"
                           required>
                </div>
                
                <div class="wpai-form-group">
                    <label for="wpai-prompt" class="wpai-form-label">
                        <?php _e('Prompt de Generación', 'wp-ai-content-scheduler'); ?>
                    </label>
                    <textarea id="wpai-prompt" 
                              name="prompt" 
                              class="wpai-form-textarea"
                              placeholder="<?php _e('Escribe tu prompt aquí...', 'wp-ai-content-scheduler'); ?>"
                              required></textarea>
                    <span class="wpai-form-help">
                        <?php _e('Describe qué tipo de contenido necesitas, cantidad, frecuencia y duración', 'wp-ai-content-scheduler'); ?>
                    </span>
                </div>
                
                <div class="wpai-prompt-examples">
                    <h4><?php _e('💡 Ejemplos de Prompts:', 'wp-ai-content-scheduler'); ?></h4>
                    <ul>
                        <li class="wpai-example-prompt">
                            <?php _e('📌 "Crea 30 posts sobre recetas saludables, 1 por día, con imágenes de comida, optimizado para Pinterest"', 'wp-ai-content-scheduler'); ?>
                        </li>
                        <li class="wpai-example-prompt">
                            <?php _e('📌 "Genera contenido educativo sobre JavaScript para principiantes, 3 posts por semana durante 2 meses"', 'wp-ai-content-scheduler'); ?>
                        </li>
                    </ul>
                </div>
                
                <div class="settings-grid">
                    <div class="wpai-form-group">
                        <label for="wpai-posts-per-day" class="wpai-form-label">
                            <?php _e('Posts por Día', 'wp-ai-content-scheduler'); ?>
                        </label>
                        <input type="number" 
                               id="wpai-posts-per-day" 
                               name="posts_per_day" 
                               class="wpai-form-input"
                               value="2" 
                               min="1" 
                               max="10">
                    </div>
                    
                    <div class="wpai-form-group">
                        <label for="wpai-duration" class="wpai-form-label">
                            <?php _e('Duración (días)', 'wp-ai-content-scheduler'); ?>
                        </label>
                        <input type="number" 
                               id="wpai-duration" 
                               name="duration" 
                               class="wpai-form-input"
                               value="30" 
                               min="1" 
                               max="365">
                    </div>
                    
                    <div class="wpai-form-group">
                        <label for="wpai-start-date" class="wpai-form-label">
                            <?php _e('Fecha de Inicio', 'wp-ai-content-scheduler'); ?>
                        </label>
                        <input type="date" 
                               id="wpai-start-date" 
                               name="start_date" 
                               class="wpai-form-input"
                               value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <!-- NUEVO: Selector de días de la semana -->
                <div class="wpai-form-group">
                    <label class="wpai-form-label">
                        <?php _e('📅 Días de Publicación (Opcional)', 'wp-ai-content-scheduler'); ?>
                    </label>
                    <p class="wpai-form-help">
                        <?php _e('Selecciona los días de la semana en que deseas publicar. Si no seleccionas ninguno, se usará "Posts por día" + "Duración".', 'wp-ai-content-scheduler'); ?>
                    </p>
                    <div class="wpai-schedule-grid">
                        <?php 
                        $days = array(
                            'monday' => __('Lunes', 'wp-ai-content-scheduler'),
                            'tuesday' => __('Martes', 'wp-ai-content-scheduler'),
                            'wednesday' => __('Miércoles', 'wp-ai-content-scheduler'),
                            'thursday' => __('Jueves', 'wp-ai-content-scheduler'),
                            'friday' => __('Viernes', 'wp-ai-content-scheduler'),
                            'saturday' => __('Sábado', 'wp-ai-content-scheduler'),
                            'sunday' => __('Domingo', 'wp-ai-content-scheduler')
                        );
                        ?>
                        <?php foreach ($days as $day_key => $day_label): ?>
                            <div class="wpai-day-selector">
                                <label>
                                    <input type="checkbox" 
                                           class="wpai-day-checkbox" 
                                           name="publishing_days[]" 
                                           value="<?php echo $day_key; ?>"
                                           data-day="<?php echo $day_key; ?>">
                                    <span class="day-label"><?php echo $day_label; ?></span>
                                </label>
                                <input type="time" 
                                       class="wpai-day-time" 
                                       name="publishing_times[<?php echo $day_key; ?>]"
                                       value="09:00"
                                       disabled>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="settings-grid">
                    <div class="wpai-form-group">
                        <label for="wpai-ai-model" class="wpai-form-label">
                            <?php _e('Modelo de IA', 'wp-ai-content-scheduler'); ?>
                        </label>
                        <select id="wpai-ai-model" name="ai_model" class="wpai-form-select">
                            <?php 
                            $current_model = get_option('wpai_ai_model', 'llama-3.1-70b-versatile');
                            foreach (WPAI_AI_Connector::get_available_models() as $key => $label): ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($current_model, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="wpai-form-help">
                            <?php _e('La lista se actualiza dinámicamente desde tu proveedor según tu API key.', 'wp-ai-content-scheduler'); ?>
                        </span>
                    </div>
                </div>
                
                <!-- NUEVO: Opciones de aprobación e imágenes -->
                <div class="wpai-form-group">
                    <label class="wpai-checkbox-label">
                        <input type="checkbox" 
                               id="wpai-require-approval" 
                               name="require_approval" 
                               value="1">
                        <span><?php _e('✅ Solicitar aprobación antes de publicar posts', 'wp-ai-content-scheduler'); ?></span>
                    </label>
                    <p class="wpai-form-help">
                        <?php _e('Si activas esto, los posts se crearán como borradores y necesitarán tu aprobación antes de programarse.', 'wp-ai-content-scheduler'); ?>
                    </p>
                </div>
                
                <div class="wpai-form-group">
                    <label class="wpai-checkbox-label">
                        <input type="checkbox" 
                               id="wpai-generate-images" 
                               name="generate_images" 
                               value="1"
                               checked>
                        <span><?php _e('🖼️ Generar imágenes automáticamente', 'wp-ai-content-scheduler'); ?></span>
                    </label>
                    <p class="wpai-form-help">
                        <?php printf(
                            /* translators: %s: configured image provider name */
                            __('Genera imágenes relevantes para cada post usando %s (configurable en Ajustes).', 'wp-ai-content-scheduler'),
                            esc_html($provider_label)
                        ); ?>
                    </p>
                </div>

                <div class="wpai-form-group">
                    <label class="wpai-form-label">
                        <?php _e('Proveedor de Imágenes', 'wp-ai-content-scheduler'); ?>
                    </label>
                    <div class="wpai-alert wpai-alert-info">
                        <strong><?php _e('Usando el proveedor configurado:', 'wp-ai-content-scheduler'); ?></strong>
                        <?php echo esc_html($provider_label); ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ai-settings#image-provider')); ?>" class="wpai-inline-link">
                            <?php _e('Cambiar en Configuración', 'wp-ai-content-scheduler'); ?>
                        </a>
                    </div>
                </div>
                
                <div class="wpai-button-group">
                    <button type="button" id="wpai-preview-campaign" class="wpai-button wpai-button-secondary">
                        👁️ <?php _e('Previsualizar Campaña', 'wp-ai-content-scheduler'); ?>
                    </button>
                    <button type="submit" id="wpai-generate-campaign" class="wpai-button wpai-button-large">
                        🚀 <?php _e('Generar Contenido', 'wp-ai-content-scheduler'); ?>
                    </button>
                </div>

                <div id="wpai-campaign-preview-panel" class="wpai-panel wpai-hidden" style="margin-top: 20px;">
                    <h3><?php _e('Vista previa de campaña', 'wp-ai-content-scheduler'); ?></h3>
                    <p class="wpai-form-help" id="wpai-campaign-preview-meta"></p>
                    <div id="wpai-campaign-preview-results"></div>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * Renderizar lista de campañas
     */
    private static function render_campaigns_list($campaigns) {
        ?>
        <div class="wpai-panel">
            <h2><?php _e('📊 Campañas Activas', 'wp-ai-content-scheduler'); ?></h2>
            
            <?php foreach ($campaigns as $campaign): ?>
                <div class="campaign-item" data-campaign-id="<?php echo $campaign->id; ?>">
                    <div class="campaign-info">
                        <h3><?php echo esc_html($campaign->campaign_name); ?></h3>
                        <div class="campaign-progress">
                            <?php 
                            $percentage = $campaign->total_posts > 0 
                                ? ($campaign->posts_generated / $campaign->total_posts) * 100 
                                : 0;
                            ?>
                            <div class="wpai-progress-bar">
                                <div class="wpai-progress-fill" style="width: <?php echo $percentage; ?>%">
                                    <?php echo round($percentage); ?>%
                                </div>
                            </div>
                        </div>
                        <div class="campaign-meta">
                            ⚡ <?php echo $campaign->posts_generated; ?>/<?php echo $campaign->total_posts; ?> posts generados
                            | 📅 <?php echo $campaign->posts_published; ?> publicados
                            | Status: <span class="status-<?php echo $campaign->status; ?>"><?php echo $campaign->status; ?></span>
                        </div>
                    </div>
                    <div class="campaign-actions">
                        <a href="<?php echo admin_url('admin.php?page=wp-ai-calendar&id=' . $campaign->id); ?>" 
                           class="wpai-button wpai-button-secondary">
                            📅 <?php _e('Ver Calendario', 'wp-ai-content-scheduler'); ?>
                        </a>

                        <a href="<?php echo admin_url('admin.php?page=wp-ai-pending&campaign_id=' . $campaign->id); ?>" 
                           class="wpai-button wpai-button-secondary">
                            📝 <?php _e('Ver Pendientes', 'wp-ai-content-scheduler'); ?>
                        </a>
                        
                        <?php if ($campaign->status === 'generating'): ?>
                            <button type="button" 
                                    class="wpai-button wpai-button-warning wpai-pause-campaign" 
                                    data-campaign-id="<?php echo $campaign->id; ?>">
                                ⏸️ <?php _e('Pausar', 'wp-ai-content-scheduler'); ?>
                            </button>
                        <?php elseif ($campaign->status === 'paused'): ?>
                            <button type="button" 
                                    class="wpai-button wpai-button-primary wpai-resume-campaign" 
                                    data-campaign-id="<?php echo $campaign->id; ?>">
                                ▶️ <?php _e('Reanudar', 'wp-ai-content-scheduler'); ?>
                            </button>
                        <?php endif; ?>
                        
                        <button type="button" 
                                class="wpai-button wpai-button-danger wpai-delete-campaign" 
                                data-campaign-id="<?php echo $campaign->id; ?>">
                            🗑️ <?php _e('Eliminar', 'wp-ai-content-scheduler'); ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }
    
    /**
     * Renderizar página de posts pendientes de aprobación
     */
    public static function render_pending_posts_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes.', 'wp-ai-content-scheduler'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'ai_posts_pending';

        $campaign_id = isset($_GET['campaign_id']) ? absint($_GET['campaign_id']) : 0;
        if ($campaign_id > 0) {
            $pending_posts = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE status = %s AND campaign_id = %d ORDER BY created_at DESC",
                'pending',
                $campaign_id
            ));
        } else {
            $pending_posts = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE status = %s ORDER BY created_at DESC",
                'pending'
            ));
        }
        
        ?>
        <div class="wrap wpai-container">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php if ($campaign_id > 0): ?>
                <p class="wpai-form-help">
                    <?php printf(__('Mostrando pendientes de la campaña #%d.', 'wp-ai-content-scheduler'), $campaign_id); ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ai-pending')); ?>">
                        <?php _e('Ver todas', 'wp-ai-content-scheduler'); ?>
                    </a>
                </p>
            <?php endif; ?>
            
            <?php if (empty($pending_posts)): ?>
                <div class="wpai-panel">
                    <p style="text-align: center; padding: 40px; color: #8c8f94;">
                        ✅ <?php _e('No hay posts pendientes de aprobación.', 'wp-ai-content-scheduler'); ?>
                    </p>
                </div>
            <?php else: ?>
                <p class="wpai-form-help">
                    <?php printf(_n('%d post pendiente de aprobación', '%d posts pendientes de aprobación', count($pending_posts), 'wp-ai-content-scheduler'), count($pending_posts)); ?>
                </p>
                
                <div class="wpai-pending-posts-grid">
                    <?php foreach ($pending_posts as $post): ?>
                        <div class="wpai-pending-post-card" data-post-id="<?php echo $post->id; ?>">
                            <div class="wpai-post-header">
                                <h3><?php echo esc_html($post->title); ?></h3>
                                <small style="color: #8c8f94;">
                                    📅 <?php echo date_i18n('d/m/Y H:i', strtotime($post->scheduled_date)); ?>
                                </small>
                            </div>
                            
                            <div class="wpai-post-content-preview">
                                <?php echo wp_kses_post(wp_trim_words($post->content, 50, '...')); ?>
                            </div>

                            <details class="wpai-post-full-preview">
                                <summary><?php _e('Ver contenido completo', 'wp-ai-content-scheduler'); ?></summary>
                                <div class="wpai-post-full-content">
                                    <?php echo wp_kses_post($post->content); ?>
                                </div>
                            </details>
                            
                            <?php if (!empty($post->keywords)): ?>
                                <div class="wpai-post-keywords">
                                    <?php 
                                    $keywords = json_decode($post->keywords, true);
                                    if (is_array($keywords)) {
                                        foreach (array_slice($keywords, 0, 3) as $keyword) {
                                            echo '<span class="wpai-tag">' . esc_html($keyword) . '</span>';
                                        }
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="wpai-post-actions">
                                <button class="wpai-button wpai-button-primary wpai-approve-post" data-post-id="<?php echo $post->id; ?>">
                                    ✅ <?php _e('Aprobar', 'wp-ai-content-scheduler'); ?>
                                </button>
                                <button class="wpai-button wpai-button-danger wpai-delete-pending-post" data-post-id="<?php echo $post->id; ?>">
                                    🗑️ <?php _e('Eliminar', 'wp-ai-content-scheduler'); ?>
                                </button>
                                <button class="wpai-button wpai-button-secondary wpai-edit-post" data-post-id="<?php echo $post->id; ?>">
                                    ✏️ <?php _e('Editar', 'wp-ai-content-scheduler'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
