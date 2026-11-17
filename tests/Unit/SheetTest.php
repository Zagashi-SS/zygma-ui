<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-sheet>` es un dibujo, así que lo que se vigila es lo que se rompe
 * sin que se vea: que el acento y el logo entren por sus props, que el logo
 * se escape, y que el componente siga siendo un solo nodo para Livewire.
 */
class SheetTest extends TestCase
{
    private function marcado(string $blade, array $datos = []): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade, $datos));
    }

    public function test_es_decorativo_y_lleva_una_sola_ficha_que_viaja(): void
    {
        $html = $this->marcado('<x-zygma-sheet />');

        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertSame(1, substr_count($html, 'class="zygma-sheet-vuela"'));
        $this->assertStringContainsString('--zygma-sheet-acento: var(--ui-primary-500)', $html);
    }

    public function test_el_acento_entra_por_color(): void
    {
        $this->assertStringContainsString('--zygma-sheet-acento: #1f99fe', $this->marcado('<x-zygma-sheet color="#1f99fe" />'));
    }

    /**
     * El logo va en la ficha nueva, la que viaja, en lugar de su disco; las
     * de la pila siguen con el disco gris.
     */
    public function test_el_logo_reemplaza_al_disco_de_la_ficha_nueva(): void
    {
        $sinLogo = $this->marcado('<x-zygma-sheet />');
        $conLogo = $this->marcado('<x-zygma-sheet logo="/images/brand/zygma.svg" />');

        $this->assertStringNotContainsString('<image', $sinLogo);
        $this->assertSame(1, preg_match('/class="zygma-sheet-vuela".*<image href="\/images\/brand\/zygma.svg"[^>]*transform="matrix\(/s', $conLogo));
        $this->assertSame(substr_count($sinLogo, 'var(--zygma-sheet-acento); fill-opacity: 0.85') - 1, substr_count($conLogo, 'var(--zygma-sheet-acento); fill-opacity: 0.85'));
    }

    public function test_el_logo_se_escapa(): void
    {
        $html = $this->marcado('<x-zygma-sheet :logo="$url" />', ['url' => '/logo.svg" onload="alert(1)']);

        $this->assertStringNotContainsString('onload="alert(1)"', $html);
    }

    /**
     * Dentro de Livewire un `<style>` fuera del raíz es un segundo elemento de
     * primer nivel, y el componente revienta con
     * MultipleRootElementsDetectedException en la aplicación, no aquí.
     */
    public function test_renderiza_un_solo_elemento_raiz(): void
    {
        $doc = new \DOMDocument;
        $doc->loadHTML('<?xml encoding="UTF-8">'.Blade::render('<x-zygma-sheet />'), LIBXML_NOERROR | LIBXML_NOWARNING);

        $raices = [];

        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $nodo) {
            if ($nodo->nodeType === XML_ELEMENT_NODE) {
                $raices[] = $nodo->nodeName;
            }
        }

        $this->assertSame(['div'], $raices);
    }
}
