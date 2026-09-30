<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-nav>` se comprueba por lo que renderiza: que el disparador y su
 * panel queden atados por el `for`, que el panel nazca cerrado e inerte, y que
 * la barra declare lo que un lector de pantalla necesita.
 *
 * Lo que no se prueba aquí es el movimiento: la píldora, el sentido de entrada
 * y el cambio de tamaño de la caja son del navegador, y un aserto sobre el
 * HTML no dice nada de ellos.
 */
class NavTest extends TestCase
{
    private function menu(string $extra = ''): string
    {
        return Blade::render(<<<BLADE
            <x-zygma-nav>
                <x-slot:bar>
                    <x-zygma-nav.trigger for="productos">Productos</x-zygma-nav.trigger>
                    <x-zygma-nav.link href="/precios">Precios</x-zygma-nav.link>
                    {$extra}
                </x-slot:bar>

                <x-zygma-nav.panel for="productos">Contenido</x-zygma-nav.panel>
            </x-zygma-nav>
            BLADE);
    }

    public function test_ata_el_disparador_con_su_panel_por_el_for(): void
    {
        $html = $this->menu();

        $this->assertStringContainsString("registrarDisparador('productos', \$el)", $html);
        $this->assertStringContainsString("registrarPanel('productos', \$el)", $html);
    }

    /**
     * Un panel cerrado no puede ser alcanzable por el tabulador: está montado
     * y medido, pero no existe para quien navega con teclado.
     */
    public function test_el_panel_nace_cerrado_e_inerte(): void
    {
        $html = $this->menu();

        $this->assertStringContainsString('data-cerrado', $html);
        $this->assertStringContainsString(':inert=', $html);
        $this->assertStringContainsString(':aria-hidden=', $html);
    }

    public function test_el_disparador_declara_que_despliega(): void
    {
        $html = $this->menu();

        $this->assertStringContainsString('aria-haspopup="true"', $html);
        $this->assertStringContainsString(':aria-expanded=', $html);
        // El gancho del fondo tintado, que es lo comprobable sin navegador:
        // el color lo pone el CSS y un aserto sobre el HTML no lo ve.
        $this->assertStringContainsString('zygma-nav-trigger', $html);
        $this->assertStringContainsString(':data-abierto=', $html);
    }

    public function test_las_flechas_recorren_la_barra(): void
    {
        $html = $this->menu();

        $this->assertStringContainsString('keydown.arrow-right.prevent', $html);
        $this->assertStringContainsString('keydown.arrow-left.prevent', $html);
        $this->assertStringContainsString('keydown.escape.window', $html);
    }

    /**
     * Un enlace suelto no emite `wire:navigate`: si lo quieres, lo escribes.
     * Es la misma regla del resto del paquete —Livewire solo aparece cuando
     * alguien lo pide— y este es el sitio donde más tienta romperla.
     */
    public function test_un_enlace_no_asume_livewire(): void
    {
        // Sobre la etiqueta y no sobre el documento: el JS que el componente
        // inyecta menciona `wire:navigate` en un comentario, así que un aserto
        // sobre el HTML entero pasaría por el motivo equivocado.
        $this->assertStringNotContainsString('wire:navigate', $this->anclas($this->menu()));

        $conNavegacion = Blade::render(
            '<x-zygma-nav><x-slot:bar><x-zygma-nav.link href="/a" wire:navigate>A</x-zygma-nav.link></x-slot:bar></x-zygma-nav>'
        );

        $this->assertStringContainsString('wire:navigate', $this->anclas($conNavegacion));
    }

    /** Las etiquetas de apertura de los enlaces, sin su contenido. */
    private function anclas(string $html): string
    {
        preg_match_all('/<a\b[^>]*>/s', $html, $encontradas);

        return implode("\n", $encontradas[0]);
    }

    public function test_los_retardos_del_puntero_llegan_al_componente(): void
    {
        $html = Blade::render('<x-zygma-nav open-delay="60" close-delay="400"><x-slot:bar></x-slot:bar></x-zygma-nav>');

        $this->assertStringContainsString('abrirTras: 60', $html);
        $this->assertStringContainsString('cerrarTras: 400', $html);
    }

    /**
     * Un solo elemento raíz, con la hoja y el guion DENTRO.
     *
     * Fuera serían dos raíces, y un componente Livewire cuya vista sea solo
     * esta barra reventaría con MultipleRootElementsDetectedException. Una
     * barra de navegación es justo lo que alguien monta como nodo único, así
     * que el fallo llegaría en el primer uso serio y no en el sandbox.
     */
    public function test_renderiza_un_solo_elemento_raiz(): void
    {
        $doc = new \DOMDocument;
        $doc->loadHTML(
            '<?xml encoding="UTF-8">'.$this->menu(),
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $cuerpo = $doc->getElementsByTagName('body')->item(0);
        $raices = [];

        foreach ($cuerpo->childNodes as $nodo) {
            if ($nodo->nodeType === XML_ELEMENT_NODE) {
                $raices[] = $nodo->nodeName;
            }
        }

        $this->assertSame(['nav'], $raices);
    }

    public function test_inyecta_su_css_y_su_js_una_sola_vez(): void
    {
        // Los dos en UNA página: `@once` es por render, así que dos llamadas
        // sueltas a Blade::render() inyectan dos veces con razón.
        $html = Blade::render(
            '<x-zygma-nav><x-slot:bar></x-slot:bar></x-zygma-nav>'
            .'<x-zygma-nav><x-slot:bar></x-slot:bar></x-zygma-nav>'
        );

        // Una cadena que aparece una sola vez en la hoja: `.zygma-nav-pill`
        // sale en varios selectores y contarla no distingue nada.
        $this->assertSame(1, substr_count($html, '--zygma-nav-curva: cubic-bezier'));
        $this->assertSame(1, substr_count($html, 'Alpine.data('));
    }
}
