<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Safari de iOS amplía la página al enfocar un campo de menos de 16 px, y al
 * salir no la devuelve (DUI-48). Todo lo que se escribe en el paquete mide
 * 16 px —`text-base`— debajo de `sm` y vuelve a su tamaño desde ahí.
 *
 * Se mira cada control donde se teclea, no solo `<x-zygma-input>`: los
 * buscadores del select, del pliegue y de la lista, y los editores de celda,
 * también se tocan con el dedo.
 */
class CamposSinZoomEnIosTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function controles(): array
    {
        return [
            'campo' => ['<x-zygma-input wire:model="a" />'],
            'campo xs' => ['<x-zygma-input wire:model="a" size="xs" />'],
            'campo con prefijo' => ['<x-zygma-input wire:model="a" prefix="$" />'],
            'campo de dinero' => ['<x-zygma-input wire:model="a" money />'],
            'área' => ['<x-zygma-input wire:model="a" rows="3" />'],
            'área de celda' => ['<x-zygma-input wire:model="a" rows="3" cell />'],
            'combobox' => ['<x-zygma-combobox wire:model="a" />'],
            'combobox de celda' => ['<x-zygma-combobox wire:model="a" cell />'],
            'autocompletar' => ['<x-zygma-autocomplete wire:model="a" />'],
            'calendario' => ['<x-zygma-calendar wire:model="a" />'],
            'calendario de rango' => ['<x-zygma-calendar wire:model="a" range />'],
            'calendario de celda' => ['<x-zygma-calendar wire:model="a" cell />'],
            'fecha' => ['<x-zygma-date wire:model="a" />'],
            'color' => ['<x-zygma-color wire:model="a" />'],
            'pliegue' => ['<x-zygma-fold wire:model="a" />'],
            'select con buscador' => ['<x-zygma-select wire:model="a" :options="[]" searchable />'],
            'filtro de fecha' => ['<x-zygma-date-filter wire:model="a" />'],
            'lista' => ['<x-zygma-roster wire:model="a" :options="[1 => \'Ana\']" />'],
        ];
    }

    #[DataProvider('controles')]
    public function test_lo_que_se_escribe_mide_16px_en_el_celular(string $blade): void
    {
        $campos = $this->camposDeTexto(Blade::render($blade));

        $this->assertNotEmpty($campos, 'no se pintó ningún campo de texto');

        foreach ($campos as $campo) {
            $clases = preg_split('/\s+/', $campo->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY);
            $etiqueta = $campo->ownerDocument->saveHTML($campo);

            $this->assertContains('text-base', $clases, "sin 16 px en el celular: $etiqueta");
            $this->assertNotEmpty(preg_grep('/^sm:text-/', $clases), "sin su tamaño desde sm: $etiqueta");
        }
    }

    /**
     * Los `<input>` donde se teclea y los `<textarea>`, también los que van
     * dentro de un `<template>`: el analizador de HTML4 no separa su
     * contenido, así que se recorren como cualquier otro hijo.
     *
     * @return list<DOMElement>
     */
    private function camposDeTexto(string $html): array
    {
        $documento = new DOMDocument;
        $documento->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING);

        $campos = [];

        foreach (['input', 'textarea'] as $etiqueta) {
            foreach ($documento->getElementsByTagName($etiqueta) as $campo) {
                if (! in_array($campo->getAttribute('type'), ['checkbox', 'radio', 'color', 'hidden', 'range', 'file'], true)) {
                    $campos[] = $campo;
                }
            }
        }

        return $campos;
    }
}
