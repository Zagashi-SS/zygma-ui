<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-slide>` es el diálogo anclado a un costado: se comprueba que trae su
 * misma anatomía —azulejo, título, cuerpo y pie— y lo que solo es suyo, que es
 * de qué lado entra y que el cuerpo se desplaza por dentro.
 */
class SlideTest extends TestCase
{
    /** Renderiza y deja los búferes como estaban · ver `DialogTest`. */
    private function render(string $blade): string
    {
        $nivel = ob_get_level();

        try {
            return Blade::render($blade);
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
    }

    public function test_cerrado_no_pinta_nada(): void
    {
        $html = $this->render('<x-zygma-slide title="Hola">cuerpo</x-zygma-slide>');

        $this->assertSame('', trim($html));
    }

    public function test_abierto_pinta_titulo_cuerpo_y_pie(): void
    {
        $html = $this->render(
            '<x-zygma-slide :open="true" title="Nombre ante el banco">'
            .'<x-slot:footer>Entendido</x-slot:footer>'
            .'el caso largo'
            .'</x-zygma-slide>'
        );

        $this->assertStringContainsString('Nombre ante el banco', $html);
        $this->assertStringContainsString('el caso largo', $html);
        $this->assertStringContainsString('Entendido', $html);
    }

    /** Sin pie no se pinta su barra: una franja vacía anuncia acciones que no hay. */
    public function test_sin_pie_no_hay_barra_de_pie(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringNotContainsString('border-t border-line', $html);
    }

    /** Entra por la derecha salvo que se pida lo contrario. */
    public function test_el_lado_por_defecto_es_la_derecha(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('justify-end', $html);
        $this->assertStringContainsString('rounded-l-2xl', $html);
    }

    public function test_el_lado_izquierdo_invierte_anclaje_y_radio(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" side="left" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('justify-start', $html);
        $this->assertStringContainsString('rounded-r-2xl', $html);
        $this->assertStringNotContainsString('rounded-l-2xl', $html);
    }

    /** El distintivo sale del tono, como en el diálogo. */
    public function test_el_azulejo_toma_el_color_del_tono(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" tone="warning" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('text-warning', $html);
    }

    /** Y el slot lo reemplaza cuando el panel habla de una cosa concreta. */
    public function test_el_slot_del_icono_reemplaza_al_del_tono(): void
    {
        $html = $this->render(
            '<x-zygma-slide :open="true" title="Hola">'
            .'<x-slot:icon><svg id="mio"></svg></x-slot:icon>'
            .'cuerpo'
            .'</x-zygma-slide>'
        );

        $this->assertStringContainsString('id="mio"', $html);
    }

    /**
     * Sin `dismiss` no hay aspa ni escape.
     *
     * Un panel que no sabe cerrarse no debe dibujar el botón que promete que sí.
     */
    public function test_sin_dismiss_no_hay_aspa(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringNotContainsString('aria-label="Cerrar"', $html);
        $this->assertStringNotContainsString('keydown.escape', $html);
    }

    public function test_con_dismiss_hay_aspa_telon_pulsable_y_escape(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" dismiss="cerrar" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('aria-label="Cerrar"', $html);
        $this->assertStringContainsString('keydown.escape.window="document.querySelector(\'dialog:modal\') || cerrar()"', $html);
        $this->assertStringContainsString('x-on:click="cerrar()"', $html);
        $this->assertStringContainsString('$wire.cerrar()', $html);
    }

    /**
     * Cerrar se anima: el panel sale con su transición y solo después avisa al
     * componente, que lo quita con `@if`. Quitarlo de golpe era el cierre brusco.
     */
    public function test_cerrar_se_anima_antes_de_avisar_al_componente(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" dismiss="cerrar" name="alta" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('x-transition:leave="transition duration-200', $html);
        $this->assertStringContainsString('setTimeout(() => $wire.cerrar(), espera)', $html);
        $this->assertStringContainsString('x-on:zygma-slide-cerrar.window="$event.detail?.name === \'alta\' && cerrar()"', $html);
        $this->assertStringNotContainsString('wire:click="cerrar"', $html);
    }

    /** Compacto: azulejo de 32px y menos aire arriba; sin él, el de siempre. */
    public function test_compacto_baja_la_cabecera(): void
    {
        $normal = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');
        $compacto = $this->render('<x-zygma-slide :open="true" :compact="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('px-5 pt-3.5', $normal);
        $this->assertStringContainsString('px-5 py-2.5', $compacto);
        $this->assertStringContainsString('zygma-tile-sm size-8', $compacto);
        $this->assertStringNotContainsString('zygma-tile-sm size-8', $normal);
    }

    /** En modal es la misma caja, centrada, con sus cuatro esquinas, y entra creciendo desde el centro. */
    public function test_en_modal_se_centra_y_crece_desde_el_centro(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" :modal="true" width="lg" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('items-center justify-center p-4', $html);
        $this->assertStringContainsString('width: min(36rem, 100vw - 2rem); max-height: calc(100dvh - 2rem)', $html);
        $this->assertStringContainsString('rounded-2xl border', $html);
        $this->assertStringContainsString('x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"', $html);
        $this->assertStringNotContainsString('justify-end', $html);
    }

    /** El riel va en su columna del lado que mira al centro, fuera de la tarjeta del contenido; sin él, ni columna ni tarjeta. */
    public function test_el_riel_va_en_su_columna_al_costado(): void
    {
        $con = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo<x-slot:rail><button>Ampliar</button></x-slot:rail></x-zygma-slide>');
        $sin = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('<aside class="flex w-11 shrink-0 flex-col items-center justify-center gap-1 max-sm:hidden order-first"', $con);
        $this->assertStringContainsString('overflow-hidden sm:my-2 sm:rounded-xl sm:border sm:border-line sm:bg-panel sm:mr-2', $con);
        $this->assertStringNotContainsString('sm:rounded-xl sm:border sm:border-line sm:bg-panel', $sin);
        $this->assertStringContainsString('transition-[width] duration-300', $con);
        $this->assertStringContainsString('<button>Ampliar</button>', $con);
        $this->assertStringNotContainsString('<aside', $sin);
    }

    /**
     * En el celular el panel ya ocupa la pantalla y la columna del riel le
     * quitaba 52 de 390 px al formulario (DUI-48). Ahí el riel sube a la
     * cabecera, entre el título y la equis, con las mismas acciones.
     */
    public function test_en_el_celular_el_riel_sube_a_la_cabecera(): void
    {
        $con = $this->render('<x-zygma-slide :open="true" dismiss="cerrar" title="Hola">cuerpo<x-slot:rail><button>Ampliar</button></x-slot:rail></x-zygma-slide>');
        $sin = $this->render('<x-zygma-slide :open="true" dismiss="cerrar" title="Hola">cuerpo</x-zygma-slide>');

        $enCabecera = strpos($con, '<div class="flex shrink-0 items-center gap-1 sm:hidden">');

        $this->assertNotFalse($enCabecera);
        $this->assertGreaterThan(strpos($con, 'id="panel-titulo"'), $enCabecera);
        $this->assertLessThan(strpos($con, 'aria-label="Cerrar"'), $enCabecera);
        $this->assertSame(2, substr_count($con, '<button>Ampliar</button>'));
        $this->assertStringNotContainsString('sm:hidden', $sin);
    }

    /** El cuerpo se desplaza por dentro, no la página. */
    public function test_el_cuerpo_se_desplaza_por_dentro(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('overflow-y-auto', $html);
    }

    /**
     * A sangre, el cuerpo pierde el relleno, gana el filete de arriba y deja
     * la sangría de la cabecera en `--zygma-gutter`, que es lo que alinea los
     * distintivos de x-zygma-inspector con el azulejo.
     */
    public function test_a_sangre_el_cuerpo_va_sin_relleno_y_deja_la_sangria(): void
    {
        $cuerpo = fn (string $props): string => preg_match('/<div\s+class="min-h-0 flex-1 overflow-y-auto[^"]*"/', $this->render('<x-zygma-slide :open="true" title="T" '.$props.'>c</x-zygma-slide>'), $m) ? $m[0] : '';

        $this->assertStringContainsString('px-5 pb-5 pt-3.5', $cuerpo(''));
        $this->assertStringNotContainsString('--zygma-gutter', $cuerpo(''));

        $this->assertStringNotContainsString('px-5', $cuerpo('flush'));
        $this->assertStringContainsString('border-t border-line [--zygma-gutter:1.25rem]', $cuerpo('flush'));
    }

    /** Comparte cromo y telón con el diálogo: una sola superficie que calibrar. */
    public function test_usa_el_cromo_del_dialogo(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('zygma-dialog-chrome', $html);
        $this->assertStringContainsString('zygma-dialog-backdrop', $html);
    }

    /**
     * Se teletransporta al `body`, y eso no es cosmético.
     *
     * `position: fixed` deja de anclarse a la ventana en cuanto un ancestro
     * tiene `transform`, `filter`, `perspective` o `contain`. Un panel que se
     * suelta al lado de un campo no puede exigir que nadie use ninguna de esas
     * cosas por encima, y el síntoma de que falle es mudo: el DOM dice que está
     * visible y la pantalla no lo enseña.
     */
    public function test_se_teletransporta_al_body(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString('x-teleport="body"', $html);
    }

    /** La hoja va una sola vez aunque haya dos paneles montados. */
    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = $this->render(
            '<x-zygma-slide :open="true" title="Uno">a</x-zygma-slide>'
            .'<x-zygma-slide :open="true" title="Dos">b</x-zygma-slide>'
        );

        $this->assertSame(1, substr_count($html, '.zygma-dialog-chrome {'));
    }

    /**
     * La cabecera centra el título contra el azulejo, igual que el diálogo, y
     * el botón de cerrar se queda arriba por su cuenta: antes se apoyaba en
     * que todo el flex estuviera alineado al borde superior, y con
     * `items-center` se habría ido al centro con el título.
     */
    public function test_la_cabecera_centra_el_titulo_y_el_cerrar(): void
    {
        $html = $this->sinHojas($this->render(
            '<x-zygma-slide :open="true" title="Un título que ocupa dos líneas enteras" dismiss="cerrar">cuerpo</x-zygma-slide>'
        ));

        $this->assertStringContainsString('items-center', $html);
        $this->assertStringNotContainsString('items-start', $html, 'volvió la alineación por el borde superior');
        $this->assertStringNotContainsString('pt-1.5', $html, 'volvió el padding que compensaba a ojo');
        $this->assertStringNotContainsString('self-start', $html, 'el botón de cerrar volvió a la esquina, fuera de la línea del título');
    }

    /** Ver la nota del mismo método en DialogTest. */
    private function sinHojas(string $html): string
    {
        return (string) preg_replace('/<style[^>]*>.*?<\/style>/s', '', $html);
    }

    /** La caja del panel, que es la que lleva el `style` de las medidas. */
    private function caja(string $props): string
    {
        $html = $this->render('<x-zygma-slide :open="true" title="T" '.$props.'>c</x-zygma-slide>');
        preg_match('/<div\s+x-ref="caja".*?>/s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_por_defecto_ocupa_el_costado_con_el_ancho_de_siempre(): void
    {
        $caja = $this->caja('');

        $this->assertStringContainsString('width: min(28rem, 100vw)', $caja);
        $this->assertStringContainsString('h-full', $caja);
        $this->assertStringContainsString('rounded-l-2xl border-l', $caja);
    }

    public function test_el_ancho_acepta_un_nombre_o_una_medida(): void
    {
        $this->assertStringContainsString('width: min(36rem, 100vw)', $this->caja('width="lg"'));
        $this->assertStringContainsString('width: min(40vw, 100vw)', $this->caja('width="40vw"'));
    }

    /**
     * Una medida va a un atributo `style`, así que lo que no es una medida no
     * entra: cae al valor por defecto.
     */
    public function test_lo_que_no_es_una_medida_no_llega_al_estilo(): void
    {
        $caja = $this->caja('width="10px; background: red"');

        $this->assertStringContainsString('width: min(28rem, 100vw)', $caja);
        $this->assertStringNotContainsString('background', $caja);
    }

    /** Con un alto propio flota: margen, las cuatro esquinas y tope en la pantalla. */
    public function test_con_alto_propio_flota_arriba(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="T" height="auto">c</x-zygma-slide>');
        $caja = $this->caja('height="auto"');

        $this->assertStringContainsString('items-start p-4', $html);
        $this->assertStringContainsString('height: auto; max-height: calc(100dvh - 2rem)', $caja);
        $this->assertStringContainsString('rounded-2xl border', $caja);
        $this->assertStringNotContainsString('h-full', $caja);
        $this->assertStringContainsString('height: 60vh', $this->caja('height="60vh"'));
    }

    /**
     * El foco va al `[autofocus]` cuando la caja ya se ve: dos frames después
     * de encender `visible`, porque `x-show` la muestra en un frame. En un
     * nextTick la encontraba oculta y el foco no llegaba (DUI-89).
     */
    public function test_el_foco_espera_a_que_la_caja_se_vea(): void
    {
        $html = $this->render('<x-zygma-slide :open="true" title="Hola">cuerpo</x-zygma-slide>');

        $this->assertStringContainsString("visible = true; requestAnimationFrame(() => requestAnimationFrame(() => (\$el.querySelector('[autofocus]')", $html);
    }
}
