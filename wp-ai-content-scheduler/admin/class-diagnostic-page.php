<?php
/**
 * Página de Diagnóstico Operativo
 *
 * Muestra estado de WP Cron, conectividad de APIs y últimas ejecuciones.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Diagnostic_Page {

    /**
     * Renderizar página de diagnóstico
     */
    public static function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('No tienes permisos suficientes.', 'wp-ai-content-scheduler'));
        }

        $cron_info    = self::get_cron_info();
        $api_status   = self::get_api_status();
        $recent_logs  = self::get_recent_logs();
        $campaign_summary = self::get_campaign_summary();

        ?>
        <div class="wrap wpai-container">
            <h1><?php _e('🔍 Diagnóstico Operativo', 'wp-ai-content-scheduler'); ?></h1>

            <!-- WP Cron -->
            <div class="wpai-panel" style="margin-bottom: 20px;">
                <h2><?php _e('⏱️ Estado de WP Cron', 'wp-ai-content-scheduler'); ?></h2>

                <?php if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON): ?>
                    <div class="notice notice-warning inline">
                        <p><strong><?php _e('⚠️ DISABLE_WP_CRON está activo.', 'wp-ai-content-scheduler'); ?></strong>
                        <?php _e('El cron de WordPress está deshabilitado. Configura un cron del sistema para ejecutar wp-cron.php periódicamente.', 'wp-ai-content-scheduler'); ?></p>
                    </div>
                <?php else: ?>
                    <p style="color: #27ae60;"><strong>✅ <?php _e('WP Cron habilitado.', 'wp-ai-content-scheduler'); ?></strong></p>
                <?php endif; ?>

                <?php if (!empty($cron_info)): ?>
                    <table class="widefat striped" style="margin-top: 15px;">
                        <thead>
                            <tr>
                                <th><?php _e('Hook', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Próxima ejecución', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Argumentos', 'wp-ai-content-scheduler'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cron_info as $entry): ?>
                                <tr>
                                    <td><code><?php echo esc_html($entry['hook']); ?></code></td>
                                    <td><?php echo esc_html(date_i18n('d/m/Y H:i:s', $entry['timestamp'])); ?></td>
                                    <td><code><?php echo esc_html(json_encode($entry['args'])); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #8c8f94;"><?php _e('No hay eventos cron programados para el plugin.', 'wp-ai-content-scheduler'); ?></p>
                <?php endif; ?>
            </div>

            <!-- APIs -->
            <div class="wpai-panel" style="margin-bottom: 20px;">
                <h2><?php _e('🔑 Estado de APIs', 'wp-ai-content-scheduler'); ?></h2>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php _e('Servicio', 'wp-ai-content-scheduler'); ?></th>
                            <th><?php _e('API Key', 'wp-ai-content-scheduler'); ?></th>
                            <th><?php _e('Estado', 'wp-ai-content-scheduler'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($api_status as $service => $info): ?>
                            <tr>
                                <td><strong><?php echo esc_html($service); ?></strong></td>
                                <td><?php echo $info['has_key'] ? '✅ ' . __('Configurada', 'wp-ai-content-scheduler') : '❌ ' . __('No configurada', 'wp-ai-content-scheduler'); ?></td>
                                <td><?php echo esc_html($info['note']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin-top: 10px;">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-ai-settings')); ?>" class="button button-secondary">
                        <?php _e('Ir a Configuración', 'wp-ai-content-scheduler'); ?>
                    </a>
                </p>
            </div>

            <!-- Resumen de campañas -->
            <div class="wpai-panel" style="margin-bottom: 20px;">
                <h2><?php _e('📊 Resumen de Campañas', 'wp-ai-content-scheduler'); ?></h2>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php _e('Estado', 'wp-ai-content-scheduler'); ?></th>
                            <th><?php _e('Campañas', 'wp-ai-content-scheduler'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($campaign_summary as $status => $count): ?>
                            <tr>
                                <td><?php echo esc_html(ucfirst($status)); ?></td>
                                <td><?php echo intval($count); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($campaign_summary)): ?>
                            <tr><td colspan="2" style="color: #8c8f94;"><?php _e('Sin campañas registradas.', 'wp-ai-content-scheduler'); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Últimos logs -->
            <div class="wpai-panel">
                <h2><?php _e('📋 Últimas 20 Ejecuciones (Log)', 'wp-ai-content-scheduler'); ?></h2>
                <?php if (!empty($recent_logs)): ?>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php _e('Fecha', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Campaña', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Post', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Acción', 'wp-ai-content-scheduler'); ?></th>
                                <th><?php _e('Detalle', 'wp-ai-content-scheduler'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_logs as $log): ?>
                                <tr>
                                    <td><?php echo esc_html(date_i18n('d/m/Y H:i', strtotime($log->created_at))); ?></td>
                                    <td><?php echo intval($log->campaign_id); ?></td>
                                    <td><?php echo intval($log->post_id); ?></td>
                                    <td><code><?php echo esc_html($log->action); ?></code></td>
                                    <td style="max-width: 300px; word-break: break-word;"><?php echo esc_html(substr($log->details, 0, 120)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #8c8f94;"><?php _e('Sin entradas de log disponibles.', 'wp-ai-content-scheduler'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    // ---- helpers privados ----

    private static function get_cron_info() {
        $entries = array();
        $cron_array = _get_cron_array();

        if (!is_array($cron_array)) {
            return $entries;
        }

        foreach ($cron_array as $timestamp => $hooks) {
            foreach ($hooks as $hook => $hook_events) {
                if (strpos($hook, 'wpai_') === 0) {
                    foreach ($hook_events as $event) {
                        $entries[] = array(
                            'hook'      => $hook,
                            'timestamp' => $timestamp,
                            'args'      => $event['args'],
                        );
                    }
                }
            }
        }

        usort($entries, function ($a, $b) {
            return $a['timestamp'] - $b['timestamp'];
        });

        return $entries;
    }

    private static function get_api_status() {
        $current_provider = get_option('wpai_ai_provider', 'groq');

        return array(
            'OpenAI'      => array(
                'has_key' => !empty(get_option('wpai_openai_api_key', '')),
                'note'    => $current_provider === 'openai' ? __('Proveedor activo', 'wp-ai-content-scheduler') : '',
            ),
            'Groq'        => array(
                'has_key' => !empty(get_option('wpai_groq_api_key', '')),
                'note'    => $current_provider === 'groq' ? __('Proveedor activo', 'wp-ai-content-scheduler') : '',
            ),
            'Anthropic (Claude)' => array(
                'has_key' => !empty(get_option('wpai_anthropic_api_key', '')),
                'note'    => $current_provider === 'anthropic' ? __('Proveedor activo', 'wp-ai-content-scheduler') : '',
            ),
            'Unsplash'    => array(
                'has_key' => !empty(get_option('wpai_unsplash_api_key', '')),
                'note'    => get_option('wpai_image_provider', 'pollinations') === 'unsplash' ? __('Proveedor de imágenes activo', 'wp-ai-content-scheduler') : '',
            ),
        );
    }

    private static function get_recent_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'ai_generation_logs';
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d",
                20
            )
        );
    }

    private static function get_campaign_summary() {
        global $wpdb;
        $table   = $wpdb->prefix . 'ai_content_campaigns';
        $rows    = $wpdb->get_results("SELECT status, COUNT(*) as total FROM $table GROUP BY status");
        $summary = array();
        foreach ($rows as $row) {
            $summary[$row->status] = $row->total;
        }
        return $summary;
    }
}
