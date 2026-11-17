<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-orbit>`: el slot al centro y los planetas repartidos en anillos.
 * El giro lo mira el navegador; aquí, el reparto, las caras y que el polvo
 * sea el mismo en cada render, que es lo que Livewire compara.
 */
class OrbitTest extends TestCase
{
    private const ITEMS = [
        ['label' => 'BBVA', 'image' => '/logos/bbva.svg'],
        ['label' => 'Nu', 'color' => '#7b1fa2'],
        ['label' => 'Klar'],
    ];

    private function render(string $blade, array $datos = []): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade, $datos));
    }

    public function test_reparte_los_planetas_entre_los_anillos(): void
    {
        $html = $this->render('<x-zygma-orbit :items="$items" :rings="2"><b>sol</b></x-zygma-orbit>', ['items' => self::ITEMS]);

        $this->assertStringContainsString('<div class="zygma-orbit-sun"><b>sol</b></div>', $html);
        $this->assertSame(2, substr_count($html, 'class="zygma-orbit-plane"'));
        $this->assertSame(3, substr_count($html, 'class="zygma-orbit-planet"'));
        // El segundo anillo, más lejos y más lento.
        $this->assertStringContainsString('--r: calc(28cqw + 10cqw * 1); --d: 46.5s;', $html);
    }

    public function test_cada_planeta_lleva_su_cara_y_el_lector_su_nombre(): void
    {
        $html = $this->render('<x-zygma-orbit :items="$items" labels />', ['items' => self::ITEMS]);

        $this->assertStringContainsString('<img src="/logos/bbva.svg" alt="">', $html);
        $this->assertMatchesRegularExpression('/style="--c: #7b1fa2;"\s*>\s*N\s*<\/span>/', $html);
        $this->assertMatchesRegularExpression('/class="zygma-orbit-face"\s*>\s*K\s*<\/span>/', $html);
        $this->assertStringContainsString('<span class="zygma-orbit-name">Klar</span>', $html);
        // Cada planeta lleva su tooltip, con o sin nombre debajo.
        $this->assertSame(3, substr_count($html, '<span class="zygma-orbit-tip">'));
        $this->assertStringContainsString('<span class="zygma-orbit-tip">BBVA</span>', $html);
        $this->assertStringContainsString('<li>Nu</li>', $html);
    }

    public function test_el_polvo_es_el_mismo_en_cada_render(): void
    {
        $orbita = '<x-zygma-orbit :items="$items" :dust="12" />';

        $this->assertSame(
            $this->render($orbita, ['items' => self::ITEMS]),
            $this->render($orbita, ['items' => self::ITEMS]),
        );
        $this->assertSame(24, substr_count($this->render($orbita, ['items' => self::ITEMS]), 'class="zygma-orbit-mote"'));
    }

    public function test_el_halo_solo_si_se_pide(): void
    {
        $this->assertStringNotContainsString('zygma-orbit-glow', $this->render('<x-zygma-orbit />'));
        $this->assertStringContainsString('--zygma-orbit-light: #eb691e;', $this->render('<x-zygma-orbit glow="#eb691e" />'));
    }
}
