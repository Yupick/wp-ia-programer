<?php
/**
 * Tests para WPAI_Prompt_Parser
 *
 * Verifica que el parser extrae correctamente cantidad, duración,
 * frecuencia y requisitos de un prompt en lenguaje natural.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class PromptParserTest extends TestCase
{
    private WPAI_Prompt_Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new WPAI_Prompt_Parser();
    }

    public function test_extract_quantity_from_prompt(): void
    {
        $result = $this->parser->parse('Crea 15 posts sobre marketing digital');
        $this->assertSame(15, $result['quantity']);
    }

    public function test_extract_duration_days(): void
    {
        $result = $this->parser->parse('Genera contenido durante 60 días');
        $this->assertSame(60, $result['duration']);
    }

    public function test_extract_duration_weeks(): void
    {
        $result = $this->parser->parse('Publica durante 4 semanas');
        $this->assertSame(28, $result['duration']);
    }

    public function test_extract_duration_months(): void
    {
        $result = $this->parser->parse('Contenido por 2 meses');
        $this->assertSame(60, $result['duration']);
    }

    public function test_extract_frequency_per_day(): void
    {
        $result = $this->parser->parse('3 posts por día sobre recetas');
        $this->assertSame(3, $result['frequency']);
    }

    public function test_extract_frequency_per_week(): void
    {
        $result = $this->parser->parse('Publica 7 posts por semana');
        $this->assertSame(1, (int) round($result['frequency']));
    }

    public function test_seo_requirement_detected(): void
    {
        $result = $this->parser->parse('Contenido SEO optimizado para Google');
        $this->assertContains('seo_optimized', $result['requirements']);
    }

    public function test_image_requirement_detected(): void
    {
        $result = $this->parser->parse('Artículos con imágenes de alta calidad');
        $this->assertContains('generate_images', $result['requirements']);
    }

    public function test_defaults_when_no_numbers_present(): void
    {
        $result = $this->parser->parse('Escribe sobre tecnología');
        $this->assertSame(30, $result['quantity']);
        $this->assertSame(30, $result['duration']);
    }

    public function test_parse_returns_required_keys(): void
    {
        $result = $this->parser->parse('Genera posts sobre viajes');
        $this->assertArrayHasKey('topics',       $result);
        $this->assertArrayHasKey('quantity',     $result);
        $this->assertArrayHasKey('frequency',    $result);
        $this->assertArrayHasKey('duration',     $result);
        $this->assertArrayHasKey('requirements', $result);
    }
}
