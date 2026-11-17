<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-empty>` es un dibujo, así que lo que se vigila no es el trazo sino
 * lo que se rompe sin que se vea: que cada causa pinte su escena, que la marca
 * del slot llegue al sello, que dos dibujos en la misma página no compartan
 * ids, y que el componente siga siendo un solo nodo para Livewire.
 */
class EmptyTest extends TestCase
{
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade));
    }

    /** @return array<string, array{string, string, bool}> */
    public static function escenas(): array
    {
        return [
            'sellos sin nada' => ['stamps', 'nothing', false],
            'sellos filtrados' => ['stamps', 'filter', true],
            'días sin nada' => ['days', 'nothing', false],
            'días filtrados' => ['days', 'filter', true],
        ];
    }

    /**
     * Las dos causas llevan escáner, y sólo la del filtro lleva corchetes: son
     * lo que dice «hay datos, pero no aquí».
     */
    #[DataProvider('escenas')]
    public function test_solo_el_filtro_lleva_corchetes(string $dibujo, string $causa, bool $corchetes): void
    {
        $html = $this->marcado("<x-zygma-empty drawing=\"{$dibujo}\" cause=\"{$causa}\" />");

        $this->assertStringContainsString('data-cause="'.$causa.'"', $html);
        $this->assertStringContainsString('zygma-empty-barre', $html);
        $this->assertSame($corchetes, str_contains($html, 'zygma-empty-cerco') || str_contains($html, 'M30 27 H26 V47 H30'));
    }

    public function test_una_causa_desconocida_cae_en_que_no_hay_nada(): void
    {
        $html = $this->marcado('<x-zygma-empty cause="otra" />');

        $this->assertStringContainsString('data-cause="nothing"', $html);
        $this->assertStringNotContainsString('zygma-empty-cerco', $html);
    }

    public function test_la_marca_del_slot_reemplaza_al_sello_generico(): void
    {
        $generico = $this->marcado('<x-zygma-empty />');
        $propio = $this->marcado('<x-zygma-empty><x-slot:mark><path d="M1 2 3 4Z" /></x-slot:mark></x-zygma-empty>');

        $this->assertStringContainsString('fill-rule="evenodd"', $generico);
        $this->assertStringContainsString('<path d="M1 2 3 4Z" />', $propio);
        $this->assertStringNotContainsString('fill-rule="evenodd"', $propio);
    }

    /**
     * Un `url(#id)` o un `href="#id"` repetido apunta al primero de la página.
     * Con la marca da igual, pero con la estela del escáner el segundo dibujo
     * pintaría con los colores del primero si estuvieran en temas distintos.
     */
    public function test_dos_dibujos_no_comparten_ids(): void
    {
        $html = $this->marcado('<x-zygma-empty drawing="days" /><x-zygma-empty drawing="days" />');

        preg_match_all('/id="(zygma-empty-[^"]+)"/', $html, $ids);

        $this->assertCount(2, $ids[1]);
        $this->assertCount(2, array_unique($ids[1]));
    }

    public function test_el_contenido_va_debajo_y_centrado_solo_si_lo_hay(): void
    {
        $solo = $this->marcado('<x-zygma-empty />');
        $conTexto = $this->marcado('<x-zygma-empty><p>No hay cambios este día</p></x-zygma-empty>');

        $this->assertStringNotContainsString('items-center', $solo);
        $this->assertSame(1, preg_match('/class="zygma-empty flex flex-col items-center[^"]*".*<\/svg>\s*<p>No hay cambios este día<\/p>/s', $conTexto));
    }

    /**
     * Ningún trazo quieto del dibujo plano se sale de su caja de 128: uno que
     * llegaba a 169 corría el dibujo a la derecha dentro del panel.
     */
    public function test_el_dibujo_plano_cabe_en_su_caja(): void
    {
        foreach (['nothing', 'filter'] as $causa) {
            preg_match_all('/<rect x="([\d.]+)" y="[^"]+" width="([\d.]+)"/', $this->marcado("<x-zygma-empty drawing=\"days\" cause=\"{$causa}\" />"), $rects, PREG_SET_ORDER);

            $this->assertNotEmpty($rects);

            foreach ($rects as [, $x, $ancho]) {
                $this->assertLessThanOrEqual(128, (float) $x + (float) $ancho, "en {$causa}, un renglón llega a ".((float) $x + (float) $ancho));
            }
        }
    }

    public function test_el_tamano_sm_cabe_en_un_panel(): void
    {
        $this->assertStringContainsString('width="120" height="71"', $this->marcado('<x-zygma-empty size="sm" />'));
        $this->assertStringContainsString('width="200" height="119"', $this->marcado('<x-zygma-empty />'));
    }

    /**
     * Dentro de Livewire un `<style>` fuera del raíz es un segundo elemento de
     * primer nivel, y el componente revienta con
     * MultipleRootElementsDetectedException en la aplicación, no aquí.
     */
    public function test_renderiza_un_solo_elemento_raiz(): void
    {
        $doc = new \DOMDocument;
        $doc->loadHTML('<?xml encoding="UTF-8">'.Blade::render('<x-zygma-empty />'), LIBXML_NOERROR | LIBXML_NOWARNING);

        $raices = [];

        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $nodo) {
            if ($nodo->nodeType === XML_ELEMENT_NODE) {
                $raices[] = $nodo->nodeName;
            }
        }

        $this->assertSame(['div'], $raices);
    }
}
