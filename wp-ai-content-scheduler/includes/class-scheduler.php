<?php
/**
 * Programador de Posts
 * 
 * Gestiona la programación y publicación automática de posts
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Scheduler {
    
    /**
     * Programar post para publicación
     * 
     * @param int $post_id ID del post
     * @param string $scheduled_date Fecha y hora de publicación (Y-m-d H:i:s)
     */
    public function schedule_post($post_id, $scheduled_date) {
        $timestamp = strtotime($scheduled_date);
        
        if ($timestamp < time()) {
            // Si la fecha es pasada, publicar inmediatamente
            wp_publish_post($post_id);
            return;
        }
        
        // Cambiar estado a 'future' (programado)
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'future',
            'post_date' => $scheduled_date,
            'post_date_gmt' => get_gmt_from_date($scheduled_date)
        ));
        
        // Programar evento de WP Cron
        wp_schedule_single_event($timestamp, 'wpai_publish_scheduled_post', array($post_id));
    }
    
    /**
     * Calcular fechas de publicación
     * 
     * @param array $settings Configuración (start_date, posts_per_day, duration)
     * @return array Array de fechas
     */
    public function calculate_schedule($settings) {
        $start_date = isset($settings['start_date']) ? $settings['start_date'] : date('Y-m-d');
        $posts_per_day = isset($settings['posts_per_day']) ? intval($settings['posts_per_day']) : 2;
        $duration = isset($settings['duration']) ? intval($settings['duration']) : 30;
        
        $schedule = array();
        $current_date = new DateTime($start_date);
        
        // Horas de publicación por defecto
        $default_times = array('09:00', '12:00', '15:00', '18:00', '21:00');
        
        for ($day = 0; $day < $duration; $day++) {
            for ($post = 0; $post < $posts_per_day; $post++) {
                $time = $default_times[$post % count($default_times)];
                
                $schedule[] = array(
                    'date' => $current_date->format('Y-m-d'),
                    'time' => $time,
                    'datetime' => $current_date->format('Y-m-d') . ' ' . $time . ':00'
                );
            }
            
            $current_date->modify('+1 day');
        }
        
        return $schedule;
    }
    
    /**
     * Obtener próximos posts programados
     * 
     * @param int $limit Cantidad de posts
     * @return array Posts programados
     */
    public function get_upcoming_posts($limit = 10) {
        $args = array(
            'post_type' => 'post',
            'post_status' => 'future',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'ASC',
            'meta_query' => array(
                array(
                    'key' => '_wpai_generated',
                    'value' => '1'
                )
            )
        );
        
        return get_posts($args);
    }
    
    /**
     * Cancelar programación de un post
     */
    public function unschedule_post($post_id) {
        wp_clear_scheduled_hook('wpai_publish_scheduled_post', array($post_id));
        
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'draft'
        ));
    }
    
    /**
     * Reprogramar post
     */
    public function reschedule_post($post_id, $new_date) {
        $this->unschedule_post($post_id);
        $this->schedule_post($post_id, $new_date);
    }
}
