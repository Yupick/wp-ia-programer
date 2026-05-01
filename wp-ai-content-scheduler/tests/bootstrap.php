<?php
/**
 * Bootstrap para tests unitarios del plugin WP AI Content Scheduler.
 *
 * Provee stubs mínimos de WordPress para ejecutar PHPUnit
 * sin necesidad del entorno completo de WP.
 *
 * Uso:
 *   vendor/bin/phpunit --bootstrap tests/bootstrap.php tests/
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../../../');
}

// ---------- Stubs de funciones WordPress ----------

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $default;
    }
}

if (!function_exists('update_option')) {
    function update_option($key, $value) {
        return true;
    }
}

if (!function_exists('wp_die')) {
    function wp_die($msg = '') {
        throw new \RuntimeException('wp_die called: ' . $msg);
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags($str));
    }
}

if (!function_exists('absint')) {
    function absint($val) {
        return abs((int) $val);
    }
}

if (!function_exists('current_time')) {
    function current_time($type) {
        return ($type === 'timestamp') ? time() : date('Y-m-d H:i:s');
    }
}

if (!function_exists('__')) {
    function __($text, $domain = '') {
        return $text;
    }
}

if (!function_exists('error_log')) {
    function error_log($msg) {
        // silenciado en tests
    }
}

if (!defined('WP_DEBUG')) {
    define('WP_DEBUG', false);
}

// ---------- Autoload de clases del plugin ----------

$plugin_includes = __DIR__ . '/../includes/';
require_once $plugin_includes . 'class-prompt-parser.php';

// Stubs de dependencias del constructor de WPAI_Content_Generator
if (!class_exists('WPAI_AI_Connector')) {
    class WPAI_AI_Connector {
        public static function get_available_models() { return []; }
        public function generate_completion($p, $o = []) { return ''; }
    }
}
if (!class_exists('WPAI_Image_Generator')) {
    class WPAI_Image_Generator {
        public function generate_and_upload($p, $t) { return null; }
    }
}
if (!class_exists('WPAI_SEO_Manager')) {
    class WPAI_SEO_Manager {
        public function optimize_post($id) {}
    }
}
if (!class_exists('WPAI_Scheduler')) {
    class WPAI_Scheduler {
        public function schedule_post($id, $date) {}
    }
}

require_once $plugin_includes . 'class-content-generator.php';
