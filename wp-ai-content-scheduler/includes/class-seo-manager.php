<?php
/**
 * Gestor de SEO
 * 
 * Genera y optimiza metadata SEO para los posts
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_SEO_Manager {
    
    private $ai_connector;
    
    public function __construct() {
        $this->ai_connector = new WPAI_AI_Connector();
    }
    
    /**
     * Generar datos SEO completos
     */
    public function generate_seo_data($title, $content, $keywords) {
        return array(
            'title' => $this->generate_seo_title($title),
            'meta_description' => $this->generate_meta_description($content),
            'focus_keyword' => $this->select_focus_keyword($keywords),
            'keywords' => $keywords,
            'slug' => $this->generate_slug($title)
        );
    }
    
    /**
     * Generar título SEO optimizado
     */
    private function generate_seo_title($title) {
        // Limitar a 60 caracteres para SEO
        if (strlen($title) > 60) {
            $title = substr($title, 0, 57) . '...';
        }
        return $title;
    }
    
    /**
     * Generar meta descripción
     */
    private function generate_meta_description($content) {
        $prompt = "Basándote en el siguiente contenido, escribe una meta descripción SEO de máximo 155 caracteres que sea atractiva y describa el valor del artículo:\n\n" . 
                  substr(strip_tags($content), 0, 500);
        
        try {
            $description = $this->ai_connector->generate_completion($prompt, array(
                'max_tokens' => 100,
                'temperature' => 0.7
            ));
            
            // Asegurar que no exceda 155 caracteres
            if (strlen($description) > 155) {
                $description = substr($description, 0, 152) . '...';
            }
            
            return trim($description);
        } catch (Exception $e) {
            // Fallback: Usar primeras palabras del contenido
            $text = strip_tags($content);
            return substr($text, 0, 152) . '...';
        }
    }
    
    /**
     * Seleccionar keyword principal
     */
    private function select_focus_keyword($keywords) {
        return !empty($keywords) ? $keywords[0] : '';
    }
    
    /**
     * Generar slug optimizado
     */
    private function generate_slug($title) {
        return sanitize_title($title);
    }
    
    /**
     * Extraer keywords del contenido
     */
    public function extract_keywords($content, $count = 5) {
        $prompt = "Extrae las " . $count . " palabras clave más importantes del siguiente texto. " .
                  "Devuelve solo las palabras separadas por comas, sin numeración ni explicación:\n\n" . 
                  substr(strip_tags($content), 0, 1000);
        
        try {
            $keywords_text = $this->ai_connector->generate_completion($prompt, array(
                'max_tokens' => 50,
                'temperature' => 0.3
            ));
            
            $keywords = array_map('trim', explode(',', $keywords_text));
            return array_slice($keywords, 0, $count);
        } catch (Exception $e) {
            return array();
        }
    }
}
