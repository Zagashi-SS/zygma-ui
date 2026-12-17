<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-photo>` reparte la forma entre dos manos: la vista pinta la cara
 * y el lienzo, y el motor recorta con la proporción que ella le pasa. Si las
 * dos no dicen lo mismo, el editor enseña un marco y sube otro.
 */
class PhotoTest extends TestCase
{
    /** @return array<string, mixed> */
    private function config(string $html): array
    {
        preg_match('/<script type="application\/json"[^>]*>(.*?)<\/script>/s', $html, $m);

        return json_decode(html_entity_decode($m[1] ?? '{}'), true) ?? [];
    }

    public function test_la_tarjeta_recorta_en_la_proporcion_de_x_zygma_card(): void
    {
        $html = Blade::render('<x-zygma-photo shape="card" wire:model="cardImage" output="1012" />');
        $config = $this->config($html);

        $this->assertEqualsWithDelta(85.6 / 53.98, $config['proporcion'], 0.0001);
        $this->assertSame(0.0372, $config['esquina']);
        $this->assertFalse($config['redonda']);
        $this->assertSame(1012, $config['salida']);

        // La cara y el lienzo, apaisados antes de que el motor los mida.
        $this->assertStringContainsString('aspect-[85.6/53.98]', $html);
        $this->assertStringContainsString('rounded-[3.72cqw]', $html);
        $this->assertMatchesRegularExpression('/style="aspect-ratio: 1\.4\d+"/', $html);
        $this->assertStringNotContainsString('aspect-square', $html);
    }

    public function test_redonda_y_cuadrada_siguen_recortando_un_cuadrado(): void
    {
        foreach (['round' => true, 'square' => false] as $forma => $redonda) {
            $html = Blade::render('<x-zygma-photo shape="'.$forma.'" wire:model="foto" />');
            $config = $this->config($html);

            $this->assertSame(1, $config['proporcion'], $forma);
            $this->assertSame($redonda, $config['redonda'], $forma);
            $this->assertStringContainsString('aspect-square', $html, $forma);
        }
    }

    public function test_una_forma_desconocida_es_redonda(): void
    {
        $config = $this->config(Blade::render('<x-zygma-photo shape="hexagon" wire:model="foto" />'));

        $this->assertTrue($config['redonda']);
        $this->assertSame(1, $config['proporcion']);
    }
}
