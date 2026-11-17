<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Los paneles flotantes llevan el cristal de x-zygma-dialog y su sombra
 * (DUI-51). El cristal es una clase de zygma-dialog.css, que la aplicación
 * importa: el panel no la inyecta, porque dentro de un x-teleport rompe
 * Alpine. Los editores de celda se quedan rectos y sin sombra, como Excel.
 */
class PanelesConCristalTest extends TestCase
{
    private const SOMBRA = 'shadow-[0_24px_64px_-16px_rgba(0,0,0,0.45)] dark:shadow-[0_28px_72px_-18px_rgba(0,0,0,0.8)]';

    /** @return array<string, array{string}> */
    public static function paneles(): array
    {
        return [
            'select' => ['<x-zygma-select wire:model="a" :options="[]" />'],
            'autocompletar' => ['<x-zygma-autocomplete wire:model="a" />'],
            'combobox' => ['<x-zygma-combobox wire:model="a" />'],
            'filtro de fecha' => ['<x-zygma-date-filter wire:model="a" />'],
            'selector de día' => ['<x-zygma-day-picker wire:model="a" />'],
            'menú de formato del calendario' => ['<x-zygma-calendar wire:model="a" />'],
        ];
    }

    #[DataProvider('paneles')]
    public function test_el_panel_lleva_el_cristal_y_la_sombra_del_dialogo(string $blade): void
    {
        $html = (string) preg_replace('/<(style|script)[^>]*>.*?<\/\1>/s', '', Blade::render($blade));

        preg_match_all('/class="([^"]*\bzygma-dialog-chrome\b[^"]*)"/', $html, $paneles);

        $this->assertNotEmpty($paneles[1], 'ningún panel lleva el cristal');
        foreach ($paneles[1] as $clases) {
            $this->assertStringContainsString(self::SOMBRA, $clases);
            $this->assertStringNotContainsString('shadow-lg', $clases);
        }
    }

    public function test_los_editores_de_celda_se_quedan_sin_cristal(): void
    {
        foreach (['<x-zygma-combobox wire:model="a" cell />', '<x-zygma-calendar wire:model="a" cell />'] as $blade) {
            $html = (string) preg_replace('/<(style|script)[^>]*>.*?<\/\1>/s', '', Blade::render($blade));

            $this->assertStringNotContainsString('zygma-dialog-chrome', $html, $blade);
        }
    }

    /**
     * La hoja va sin capa: un `box-shadow` suelto ganaba a `shadow-*` y a
     * `ring-*` de Tailwind, y el diálogo nunca pintó su sombra.
     */
    public function test_el_cristal_suma_la_sombra_y_el_anillo_de_tailwind(): void
    {
        $hoja = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-dialog.css');

        preg_match('/\.zygma-dialog-chrome \{.*?box-shadow:([^;]+);/s', $hoja, $m);

        $this->assertNotEmpty($m);
        foreach (['--ui-glint-edge', '--tw-ring-shadow', '--tw-shadow'] as $parte) {
            $this->assertStringContainsString($parte, $m[1]);
        }
    }
}
