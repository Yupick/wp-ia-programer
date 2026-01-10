<?php
/**
 * Gestor de Base de Datos
 * 
 * Crea y gestiona las tablas personalizadas del plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_DB_Manager {
    
    /**
     * Crear tablas del plugin
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_prefix = $wpdb->prefix;
        
        // Tabla de campañas (ACTUALIZADA)
        $sql_campaigns = "CREATE TABLE IF NOT EXISTS {$table_prefix}ai_content_campaigns (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            campaign_name VARCHAR(255) NOT NULL,
            prompt TEXT NOT NULL,
            status VARCHAR(50) DEFAULT 'pending',
            total_posts INT DEFAULT 0,
            posts_generated INT DEFAULT 0,
            posts_published INT DEFAULT 0,
            start_date DATE,
            end_date DATE,
            requires_approval BOOLEAN DEFAULT 0,
            publishing_schedule LONGTEXT,
            settings LONGTEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Tabla de posts generados
        $sql_posts = "CREATE TABLE IF NOT EXISTS {$table_prefix}ai_generated_posts (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            campaign_id BIGINT(20) UNSIGNED,
            post_id BIGINT(20) UNSIGNED,
            scheduled_date DATETIME,
            generation_status VARCHAR(50) DEFAULT 'pending',
            approval_status VARCHAR(50) DEFAULT 'approved',
            ai_model VARCHAR(100),
            tokens_used INT DEFAULT 0,
            generation_time FLOAT DEFAULT 0,
            error_message TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY campaign_id (campaign_id),
            KEY post_id (post_id),
            KEY scheduled_date (scheduled_date),
            KEY generation_status (generation_status),
            KEY approval_status (approval_status)
        ) $charset_collate;";
        
        // NUEVA: Tabla de posts pendientes de aprobación
        $sql_posts_pending = "CREATE TABLE IF NOT EXISTS {$table_prefix}ai_posts_pending (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            campaign_id BIGINT(20) UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            content LONGTEXT,
            keywords LONGTEXT,
            category VARCHAR(255),
            image_url LONGTEXT,
            image_id BIGINT(20) UNSIGNED,
            scheduled_date DATETIME,
            status VARCHAR(50) DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY campaign_id (campaign_id),
            KEY status (status),
            KEY scheduled_date (scheduled_date)
        ) $charset_collate;";
        
        // Tabla de logs
        $sql_logs = "CREATE TABLE IF NOT EXISTS {$table_prefix}ai_generation_logs (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            campaign_id BIGINT(20) UNSIGNED,
            post_id BIGINT(20) UNSIGNED,
            action VARCHAR(100),
            details LONGTEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY campaign_id (campaign_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_campaigns);
        dbDelta($sql_posts);
        dbDelta($sql_posts_pending);
        dbDelta($sql_logs);
    }
    
    /**
     * Eliminar tablas (cuidado!)
     */
    public static function drop_tables() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'ai_content_campaigns',
            $wpdb->prefix . 'ai_generated_posts',
            $wpdb->prefix . 'ai_posts_pending',
            $wpdb->prefix . 'ai_generation_logs'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
    }
    
    /**
     * Log de acción
     */
    public static function log_action($campaign_id, $post_id, $action, $details = '') {
        global $wpdb;
        
        $table = $wpdb->prefix . 'ai_generation_logs';
        
        $wpdb->insert($table, array(
            'campaign_id' => $campaign_id,
            'post_id' => $post_id,
            'action' => $action,
            'details' => is_array($details) ? json_encode($details) : $details,
            'created_at' => current_time('mysql')
        ));
    }
}
