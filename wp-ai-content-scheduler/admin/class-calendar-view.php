<?php
/**
 * Calendar View
 * 
 * Vista de calendario de publicaciones
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Calendar_View {
    
    /**
     * Renderizar página de calendario
     */
    public static function render_calendar_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes.', 'wp-ai-content-scheduler'));
        }
        
        $campaign_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        // Si no hay ID de campaña, mostrar lista de campañas
        if (!$campaign_id) {
            self::render_campaign_selector();
            return;
        }
        
        $generator = new WPAI_Content_Generator();
        $stats = $generator->get_campaign_stats($campaign_id);
        
        if (!$stats || !isset($stats['posts'])) {
            echo '<div class="wrap"><div class="notice notice-error"><p>' . __('La campaña no existe o no tiene posts. ID: ' . esc_html($campaign_id), 'wp-ai-content-scheduler') . '</p></div>';
            echo '<p><a href="' . admin_url('admin.php?page=wp-ai-calendar') . '" class="button button-secondary">' . __('← Volver a Campañas', 'wp-ai-content-scheduler') . '</a></p></div>';
            return;
        }
        
        ?>
        <div class="wrap wpai-container">
            <h1><?php _e('📅 Calendario de Publicaciones', 'wp-ai-content-scheduler'); ?></h1>
            
            <p style="margin-bottom: 20px;">
                <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ai-calendar')); ?>" class="button button-secondary">
                    ← <?php _e('Cambiar Campaña', 'wp-ai-content-scheduler'); ?>
                </a>
            </p>
            
            <?php self::render_calendar($stats['posts']); ?>
        </div>
        <?php
    }
    
    /**
     * Renderizar selector de campañas
     */
    public static function render_campaign_selector() {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ai_content_campaigns';
        $campaigns = $wpdb->get_results(
            "SELECT id, campaign_name AS title, status, posts_generated, created_at FROM {$table} ORDER BY created_at DESC"
        );
        
        ?>
        <div class="wrap wpai-container">
            <h1><?php _e('📅 Calendario de Publicaciones', 'wp-ai-content-scheduler'); ?></h1>
            
            <?php if (empty($campaigns)): ?>
                <div class="notice notice-info">
                    <p><?php _e('No hay campañas disponibles. Crea una campaña para ver el calendario.', 'wp-ai-content-scheduler'); ?></p>
                </div>
                <p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ai-content')); ?>" class="button button-primary">
                        <?php _e('Crear Campaña', 'wp-ai-content-scheduler'); ?>
                    </a>
                </p>
            <?php else: ?>
                <div class="wpai-campaign-selector">
                    <h2><?php _e('Selecciona una Campaña', 'wp-ai-content-scheduler'); ?></h2>
                    
                    <div class="wpai-campaigns-grid">
                        <?php foreach ($campaigns as $campaign): ?>
                            <a href="<?php echo esc_url(add_query_arg('id', $campaign->id, admin_url('admin.php?page=wp-ai-calendar'))); ?>" 
                               class="wpai-campaign-card" 
                               style="text-decoration: none; color: inherit;">
                                
                                <div class="wpai-campaign-card-header">
                                    <h3><?php echo esc_html($campaign->title); ?></h3>
                                    <span class="wpai-status-badge" style="background-color: <?php 
                                        echo $campaign->status === 'active' ? '#27ae60' : 
                                             ($campaign->status === 'paused' ? '#f39c12' : '#95a5a6'); 
                                    ?>;">
                                        <?php echo esc_html(ucfirst($campaign->status)); ?>
                                    </span>
                                </div>
                                
                                <div class="wpai-campaign-card-body">
                                    <p><strong><?php _e('Posts Generados:', 'wp-ai-content-scheduler'); ?></strong> <?php echo intval($campaign->posts_generated); ?></p>
                                    <p><strong><?php _e('Creada:', 'wp-ai-content-scheduler'); ?></strong> <?php echo date_i18n('d/m/Y H:i', strtotime($campaign->created_at)); ?></p>
                                </div>
                                
                                <div class="wpai-campaign-card-footer">
                                    <?php _e('Ver Calendario →', 'wp-ai-content-scheduler'); ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <style>
            .wpai-campaign-selector {
                margin-top: 30px;
            }
            
            .wpai-campaigns-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
                margin-top: 20px;
            }
            
            .wpai-campaign-card {
                background: white;
                border: 2px solid #e0e0e0;
                border-radius: 8px;
                padding: 20px;
                transition: all 0.3s ease;
                display: flex;
                flex-direction: column;
            }
            
            .wpai-campaign-card:hover {
                border-color: #2196F3;
                box-shadow: 0 4px 12px rgba(33, 150, 243, 0.15);
                transform: translateY(-2px);
            }
            
            .wpai-campaign-card-header {
                display: flex;
                justify-content: space-between;
                align-items: start;
                margin-bottom: 15px;
            }
            
            .wpai-campaign-card-header h3 {
                margin: 0;
                font-size: 16px;
                flex: 1;
            }
            
            .wpai-status-badge {
                padding: 4px 8px;
                border-radius: 4px;
                color: white;
                font-size: 12px;
                font-weight: bold;
                white-space: nowrap;
            }
            
            .wpai-campaign-card-body {
                flex: 1;
                margin-bottom: 15px;
            }
            
            .wpai-campaign-card-body p {
                margin: 8px 0;
                font-size: 14px;
                color: #666;
            }
            
            .wpai-campaign-card-footer {
                padding-top: 15px;
                border-top: 1px solid #e0e0e0;
                color: #2196F3;
                font-weight: 600;
                font-size: 14px;
            }
        </style>
        <?php
    }
    
    /**
     * Renderizar calendario
     */

    private static function render_calendar($posts) {
        // Agrupar posts por fecha
        $posts_by_date = array();
        foreach ($posts as $post) {
            $date = date('Y-m-d', strtotime($post->scheduled_date));
            if (!isset($posts_by_date[$date])) {
                $posts_by_date[$date] = array();
            }
            $posts_by_date[$date][] = $post;
        }
        
        ?>
        <div class="wpai-panel">
            <div class="wpai-calendar">
                <?php
                $days = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
                foreach ($days as $day):
                ?>
                    <div class="calendar-header"><?php echo $day; ?></div>
                <?php endforeach; ?>
                
                <?php
                // Generar días del mes
                $start_date = date('Y-m-01');
                $end_date = date('Y-m-t');
                $current_date = new DateTime($start_date);
                $end = new DateTime($end_date);
                
                while ($current_date <= $end):
                    $date_str = $current_date->format('Y-m-d');
                    $day_posts = isset($posts_by_date[$date_str]) ? $posts_by_date[$date_str] : array();
                ?>
                    <div class="calendar-day">
                        <div class="calendar-day-number"><?php echo $current_date->format('j'); ?></div>
                        <?php foreach ($day_posts as $post): 
                            $title = '';
                            $is_pending = false;
                            if (!empty($post->post_id)) {
                                $wp_post = get_post($post->post_id);
                                if ($wp_post) {
                                    $title = $wp_post->post_title;
                                }
                            } else {
                                $title = isset($post->title) ? $post->title : __('Post pendiente', 'wp-ai-content-scheduler');
                                $is_pending = true;
                            }

                            if (!empty($title)):
                        ?>
                            <div class="calendar-post">
                                <div><?php echo esc_html(wp_trim_words($title, 5)); ?></div>
                                <div class="calendar-post-time">
                                    <?php echo date('H:i', strtotime($post->scheduled_date)); ?>
                                    <?php if ($is_pending): ?>
                                        · <?php _e('Pendiente', 'wp-ai-content-scheduler'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php 
                            endif;
                        endforeach; ?>
                    </div>
                <?php
                    $current_date->modify('+1 day');
                endwhile;
                ?>
            </div>
        </div>
        <?php
    }
}
