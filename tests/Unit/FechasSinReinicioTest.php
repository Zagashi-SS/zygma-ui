<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Los componentes de fecha no se reinician cuando cambia su configuración
 * (DUI-56), que es lo que DUI-18 arregló en el select.
 *
 * Si el `x-data` cambia entre dos renders de Livewire, Alpine reinicia el
 * componente con su valor de partida y `x-modelable` lo sube: el dato se
 * vacía sin que nadie lo toque, y con `public string` la petición muere. Pasa
 * tras la medianoche del servidor —cambia `today`— y siempre que `:min` o
 * `:max` dependen del estado. Así que el `x-data` no puede llevar nada que
 * cambie: la configuración viaja en un `<script>` JSON hijo.
 */
class FechasSinReinicioTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function componentes(): array
    {
        return [
            'calendario' => [
                '<x-zygma-calendar wire:model="dia" today="2026-11-18" min="2026-11-01" max="2026-11-30" value="2026-11-10" />',
                '<x-zygma-calendar wire:model="dia" today="2026-11-19" min="2026-11-02" max="2026-12-01" value="2026-11-11" />',
            ],
            'calendario de rango' => [
                '<x-zygma-calendar wire:model="rango" range today="2026-11-18" min="2026-11-01" />',
                '<x-zygma-calendar wire:model="rango" range today="2026-11-19" min="2026-11-02" />',
            ],
            'selector de día' => [
                '<x-zygma-day-picker wire:model="dia" today="2026-11-18" min="2026-11-01" max="2026-11-18" value="2026-11-10" />',
                '<x-zygma-day-picker wire:model="dia" today="2026-11-19" min="2026-11-02" max="2026-11-19" value="2026-11-11" />',
            ],
            'chip de fecha' => [
                '<x-zygma-date-filter wire:model="fecha" today="2026-11-18" />',
                '<x-zygma-date-filter wire:model="fecha" today="2026-11-19" />',
            ],
        ];
    }

    /** @return list<string> Cada `x-data` de la página, también el de los calendarios anidados. */
    private function xDatas(string $html): array
    {
        preg_match_all('/\sx-data="([^"]*)"/', $html, $m);

        return $m[1];
    }

    #[DataProvider('componentes')]
    public function test_cambiar_la_configuracion_no_cambia_el_x_data(string $antes, string $despues): void
    {
        $ayer = Blade::render($antes);
        $hoy = Blade::render($despues);

        $this->assertNotEmpty($this->xDatas($hoy));
        $this->assertSame($this->xDatas($ayer), $this->xDatas($hoy), 'el x-data cambió con la configuración: Alpine reiniciaría el componente');
        $this->assertStringContainsString('"today":"2026-11-19"', $hoy, 'la configuración nueva no llegó a la página');
    }
}
