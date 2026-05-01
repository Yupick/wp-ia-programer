<?php
/**
 * Parser de Prompts
 * 
 * Analiza y extrae información del prompt del usuario
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPAI_Prompt_Parser {

    /**
     * Normaliza texto para matching robusto (acentos, mayúsculas, espacios).
     *
     * @param string $text
     * @return string
     */
    private function normalize_text($text) {
        $text = strtolower((string) $text);
        $text = strtr($text, array(
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n'
        ));

        return preg_replace('/\s+/', ' ', trim($text));
    }
    
    /**
     * Parsear prompt del usuario
     * 
     * @param string $prompt
     * @return array Datos extraídos
     */
    public function parse($prompt) {
        $data = array(
            'topics' => $this->extract_topics($prompt),
            'quantity' => $this->extract_quantity($prompt),
            'frequency' => $this->extract_frequency($prompt),
            'duration' => $this->extract_duration($prompt),
            'requirements' => $this->extract_requirements($prompt)
        );
        
        return $data;
    }
    
    /**
     * Extraer temas mencionados
     */
    private function extract_topics($prompt) {
        // Buscar patrones como "sobre X, Y y Z" o "temas: X, Y, Z"
        $patterns = array(
            '/sobre\s+(?:los\s+)?(?:siguientes\s+)?temas?:\s*([^,.]+(?:,\s*[^,.]+)*)/i',
            '/temas?:\s*([^,.]+(?:,\s*[^,.]+)*)/i'
        );
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $prompt, $matches)) {
                $topics = array_map('trim', explode(',', $matches[1]));
                return array_filter($topics);
            }
        }
        
        return array();
    }
    
    /**
     * Extraer cantidad de posts
     */
    private function extract_quantity($prompt) {
        // Buscar "X posts", "X temas", "X publicaciones"
        if (preg_match('/(\d+)\s*(?:posts?|temas?|publicaciones?|art[ií]culos?)/i', $prompt, $matches)) {
            return intval($matches[1]);
        }
        
        return 30; // Default
    }
    
    /**
     * Extraer frecuencia (posts por día)
     */
    private function extract_frequency($prompt) {
        $normalized = $this->normalize_text($prompt);

        if (preg_match('/(\d+)\s*(?:posts?|publicaciones?|articulos?)?\s*(?:por\s+dia|diarios?)/i', $normalized, $matches)) {
            return intval($matches[1]);
        }
        
        if (preg_match('/(\d+)\s*(?:posts?|publicaciones?|articulos?)?\s*(?:por\s+semana|semanales?)/i', $normalized, $matches)) {
            return round(intval($matches[1]) / 7, 1);
        }
        
        return 2; // Default
    }
    
    /**
     * Extraer duración en días
     */
    private function extract_duration($prompt) {
        $normalized = $this->normalize_text($prompt);

        if (preg_match('/(\d+)\s*dias?/i', $normalized, $matches)) {
            return intval($matches[1]);
        }
        
        if (preg_match('/(\d+)\s*semanas?/i', $normalized, $matches)) {
            return intval($matches[1]) * 7;
        }
        
        if (preg_match('/(\d+)\s*meses?/i', $normalized, $matches)) {
            return intval($matches[1]) * 30;
        }
        
        return 30; // Default
    }
    
    /**
     * Extraer requisitos especiales
     */
    private function extract_requirements($prompt) {
        $requirements = array();
        $normalized = $this->normalize_text($prompt);
        
        // SEO
        if (preg_match('/seo|optimizado/i', $normalized)) {
            $requirements[] = 'seo_optimized';
        }
        
        // Imágenes
        if (preg_match('/imagenes?|fotos?|visuales?/i', $normalized)) {
            $requirements[] = 'generate_images';
        }
        
        // Redes sociales
        if (preg_match('/redes\s+sociales|instagram|facebook|twitter/i', $normalized)) {
            $requirements[] = 'social_media';
        }
        
        return $requirements;
    }
}
