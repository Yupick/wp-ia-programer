<?php
/**
 * Tests para WPAI_Content_Generator::calculate_publishing_schedule()
 *
 * Verifica que el cálculo de fechas respeta días seleccionados,
 * posts por día y límites de total de posts.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class ScheduleTest extends TestCase
{
    private WPAI_Content_Generator $generator;

    protected function setUp(): void
    {
        $this->generator = new WPAI_Content_Generator();
    }

    // ── helpers ──────────────────────────────────────────────

    /** Día de la semana en inglés en minúsculas de una fecha 'Y-m-d'. */
    private function dayOf(string $date): string
    {
        return strtolower(date('l', strtotime($date)));
    }

    // ── tests ────────────────────────────────────────────────

    public function test_returns_correct_total_without_day_filter(): void
    {
        $settings = [
            'start_date'    => '2026-05-01',
            'posts_per_day' => 2,
            'duration'      => 5,
        ];

        $schedule = $this->generator->calculate_publishing_schedule($settings, 10);

        $this->assertCount(10, $schedule);
    }

    public function test_all_dates_fall_on_selected_days(): void
    {
        $settings = [
            'start_date'       => '2026-05-04', // lunes
            'posts_per_day'    => 1,
            'duration'         => 30,
            'publishing_days'  => ['monday', 'wednesday', 'friday'],
            'publishing_times' => [
                'monday'    => '09:00',
                'wednesday' => '11:00',
                'friday'    => '15:00',
            ],
        ];

        $schedule = $this->generator->calculate_publishing_schedule($settings, 6);

        $this->assertCount(6, $schedule);

        foreach ($schedule as $datetime) {
            $day = $this->dayOf(substr($datetime, 0, 10));
            $this->assertContains(
                $day,
                ['monday', 'wednesday', 'friday'],
                "La fecha $datetime cae en '$day', que no está en los días seleccionados"
            );
        }
    }

    public function test_respects_publishing_time_for_day(): void
    {
        $settings = [
            'start_date'       => '2026-05-04', // lunes
            'posts_per_day'    => 1,
            'duration'         => 7,
            'publishing_days'  => ['monday'],
            'publishing_times' => ['monday' => '14:30'],
        ];

        $schedule = $this->generator->calculate_publishing_schedule($settings, 1);

        $this->assertCount(1, $schedule);
        $this->assertStringContainsString('14:30', $schedule[0]);
    }

    public function test_does_not_exceed_total_posts(): void
    {
        $settings = [
            'start_date'      => '2026-05-01',
            'posts_per_day'   => 5,
            'duration'        => 30,
            'publishing_days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
        ];

        $schedule = $this->generator->calculate_publishing_schedule($settings, 7);

        $this->assertCount(7, $schedule);
    }

    public function test_empty_schedule_when_no_matching_days_in_range(): void
    {
        // Sólo domingo durante 6 días empezando el lunes → 0 ó 1 domingo
        $settings = [
            'start_date'      => '2026-05-04', // lunes
            'posts_per_day'   => 1,
            'duration'        => 5,             // llega hasta sábado (no incluye domingo)
            'publishing_days' => ['sunday'],
        ];

        $schedule = $this->generator->calculate_publishing_schedule($settings, 5);

        // No debería haber fechas ya que el rango no alcanza al domingo
        $this->assertCount(0, $schedule);
    }
}
