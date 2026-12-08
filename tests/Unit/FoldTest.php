<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-fold>` se comprueba por lo que renderiza: qué papel ARIA declara,
 * cómo normaliza el catálogo y de dónde saca su alto.
 *
 * Lo del alto es el caso que justifica el componente: si midiera por el número
 * de opciones, filtrar con el buscador movería todo lo que tiene debajo.
 */
class FoldTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return Blade::render($blade, $data);
    }

    /**
     * El catálogo ya normalizado, tal como lo recibe Alpine. Se lee
     * decodificando y no buscando una subcadena: `@js()` decide cómo escapa, y
     * eso es suyo, no del componente.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function optionsOf(string $html): array
    {
        $this->assertSame(1, preg_match("/options: JSON\.parse\('(.*?)'\),/s", $html, $m));

        $json = json_decode('"'.$m[1].'"', flags: JSON_THROW_ON_ERROR);

        return json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_declara_el_combobox_y_su_lista(): void
    {
        $html = $this->render('<x-zygma-fold label="Marca" />');

        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('aria-haspopup="listbox"', $html);
        $this->assertStringContainsString('Marca', $html);
    }

    /**
     * El `for` de la etiqueta y el `id` del botón tienen que ser el mismo, o
     * pulsar la etiqueta no abre nada. Dos pliegues en la misma página no
     * pueden compartirlo.
     */
    public function test_cada_campo_recibe_un_identificador_propio(): void
    {
        preg_match_all('/id="([^"]+)-btn"/', $this->render('<x-zygma-fold label="A" /><x-zygma-fold label="B" />'), $m);

        $this->assertCount(2, $m[1]);
        $this->assertNotSame($m[1][0], $m[1][1]);

        $html = $this->render('<x-zygma-fold id="marca" label="Marca" />');
        $this->assertStringContainsString('for="marca-btn"', $html);
        $this->assertStringContainsString('id="marca-btn"', $html);
        $this->assertStringContainsString('aria-controls="marca-list"', $html);
    }

    /**
     * Las dos formas del catálogo llegan a Alpine como una sola: el mapa corto
     * es como lo escriben los filtros, y la lista de pares es la de
     * <x-zygma-select>. Si el componente aceptara sólo una, el consumidor
     * tendría que traducir en la vista.
     */
    public function test_el_catalogo_admite_el_mapa_corto_y_la_lista_de_pares(): void
    {
        $delMapa = $this->optionsOf($this->render(
            '<x-zygma-fold :options="$o" />',
            ['o' => ['activo' => 'Solo activos', 'inactivo' => 'Solo inactivos']]
        ));

        $this->assertSame([
            ['value' => 'activo', 'label' => 'Solo activos'],
            ['value' => 'inactivo', 'label' => 'Solo inactivos'],
        ], $delMapa);

        $deLaLista = $this->optionsOf($this->render(
            '<x-zygma-fold :options="$o" />',
            ['o' => [['value' => 'mx', 'label' => 'México']]]
        ));

        $this->assertSame([['value' => 'mx', 'label' => 'México']], $deLaLista);
    }

    /**
     * El alto sale de `rows`, no del catálogo. Es lo que hace que filtrar no
     * mueva lo que hay debajo, y la razón de que este componente no sea el
     * select con el panel en otro sitio.
     */
    public function test_el_alto_sale_de_las_filas_y_no_del_catalogo(): void
    {
        $dosOpciones = $this->render('<x-zygma-fold :options="$o" />', ['o' => ['a' => 'A', 'b' => 'B']]);
        $this->assertStringContainsString('style="height: 10rem"', $dosOpciones);

        $muchas = $this->render('<x-zygma-fold :options="$o" />', ['o' => array_map(strval(...), range(1, 300))]);
        $this->assertStringContainsString('style="height: 10rem"', $muchas);

        $tresFilas = $this->render('<x-zygma-fold rows="3" />');
        $this->assertStringContainsString('style="height: 6rem"', $tresFilas);
    }

    /**
     * El modo a sangre existe para cuando el pliegue ES la lista de su
     * contenedor y no un campo dentro de un formulario: ahí el marco dibuja una
     * caja donde no hay ninguna. Lo que se quita es el borde; la sangría del
     * texto se queda, que es lo que alinea sus rótulos con los del contenedor.
     */
    public function test_el_modo_a_sangre_quita_el_marco_y_conserva_la_sangria(): void
    {
        $conMarco = $this->render('<x-zygma-fold label="Marca" />');
        $this->assertStringContainsString('rounded-md border', $conMarco);

        $aSangre = $this->render('<x-zygma-fold flush label="Marca" />');
        $this->assertStringNotContainsString('rounded-md border', $aSangre);
        $this->assertStringContainsString('zygma-fold-flush', $aSangre);

        // La etiqueta se sangra como el disparador, o el rótulo queda pegado al
        // borde mientras su valor empieza doce píxeles más adentro.
        $this->assertMatchesRegularExpression('/<label[^>]*class="[^"]*px-3/', $aSangre);
    }

    /**
     * El interior del pliegue lo pinta Alpine, así que el morph de Livewire no
     * puede entrar: reemplazaba la lista y con ella se iba el scroll. `.self`
     * protege el nodo pero no su contenido, que es justo lo que hay que
     * proteger.
     */
    public function test_livewire_no_toca_el_interior_del_pliegue(): void
    {
        $html = $this->render('<x-zygma-fold label="Proveedor" />');

        $this->assertStringContainsString('wire:ignore', $html);
        $this->assertStringNotContainsString('wire:ignore.self', $html);
    }

    /**
     * Quien viste el pliegue desde fuera necesita saber si tiene valor puesto
     * sin abrirlo: cerrado, el rótulo es lo único que lo delata, y eso no se ve
     * de un vistazo en una columna de seis filtros.
     */
    public function test_declara_en_el_dom_que_tiene_valor_puesto(): void
    {
        $this->assertStringContainsString(':data-chosen', $this->render('<x-zygma-fold label="Marca" />'));
    }

    /**
     * `multiple` viaja en el `x-data`, y es lo ÚNICO que se puede comprobar
     * aquí: la casilla y el `aria-multiselectable` los resuelve Alpine en el
     * navegador, así que su marcado está en las dos versiones y sólo cambia el
     * valor. Afirmar que el pliegue simple «no trae casilla» sería falso —trae
     * el molde, apagado—, y este caso ya falló una vez por afirmarlo.
     *
     * Que elegir varias funcione de verdad se mide en el navegador, no aquí.
     */
    public function test_el_pliegue_declara_si_acepta_varias(): void
    {
        $this->assertStringContainsString('multiple: false', $this->render('<x-zygma-fold label="Marca" />'));
        $this->assertStringContainsString('multiple: true', $this->render('<x-zygma-fold multiple label="Marca" />'));
    }

    /**
     * Y la casilla es un dibujo, no un `<input type="checkbox">`: la fila
     * entera ya es el control —un `role="option"` que se pulsa— y meter otro
     * dentro da dos cosas pulsables para una sola decisión. El estado lo dice
     * `aria-selected`, que es lo que el lector de pantalla lee.
     */
    public function test_la_casilla_no_es_un_control_aparte(): void
    {
        $html = $this->render('<x-zygma-fold multiple label="Marca" />');

        $this->assertStringNotContainsString('type="checkbox"', $html);
        $this->assertStringContainsString(':aria-selected="isChosen(item.value)"', $html);
    }

    public function test_el_buscador_se_puede_apagar(): void
    {
        $this->assertStringContainsString('x-ref="search"', $this->render('<x-zygma-fold />'));
        $this->assertStringNotContainsString('x-ref="search"', $this->render('<x-zygma-fold :searchable="false" />'));
    }

    /**
     * El rótulo y el marcador llegan de la aplicación, así que pueden traer lo
     * que sea. Blade escapa por defecto, pero el marcador entra en el `x-data`
     * por `@js()` —otro camino, otro escapado— y ése es el que hay que mirar.
     */
    public function test_lo_que_viene_de_fuera_sale_escapado(): void
    {
        $html = $this->render('<x-zygma-fold label="<b>x</b>" placeholder="</script><b>y</b>" />');

        $this->assertStringNotContainsString('<b>x</b>', $html);
        $this->assertStringNotContainsString('</script><b>y</b>', $html);
    }

    /**
     * `xs` baja el disparador y las filas a 28 px, con el texto de 13 px
     * (DUI-15). El recorte sigue saliendo de `rows`: cinco filas de 1.75rem.
     */
    public function test_el_tamano_xs_baja_disparador_y_filas_a_28_px(): void
    {
        $chico = $this->render('<x-zygma-fold size="xs" :rows="5" />');
        $normal = $this->render('<x-zygma-fold :rows="5" />');

        $this->assertMatchesRegularExpression('/id="[^"]*-btn"[^>]*class="flex h-7 [^"]*px-2 [^"]*text-\[13px\]/s', $chico);
        $this->assertStringContainsString('flex h-7 cursor-pointer items-center px-2 text-[13px] text-content', $chico);
        $this->assertStringContainsString('8.75rem', $chico);
        $this->assertStringContainsString('flex h-8 cursor-pointer items-center px-3 text-sm text-content', $normal);
        $this->assertStringContainsString('10rem', $normal);
    }

    /**
     * El id sale del dato: uno al azar cambiaba en cada render y el morph de
     * Livewire reemplazaba el disparador y la lista.
     */
    public function test_el_id_es_el_mismo_en_cada_render(): void
    {
        $this->assertStringContainsString('id="zygma-fold-estado-btn"', Blade::render('<x-zygma-fold wire:model.live="estado" />'));
        $this->assertStringContainsString('id="zygma-fold-estado-btn"', Blade::render('<x-zygma-fold wire:model.live="estado" />'));
    }

    /**
     * Con `search-using` el pliegue pregunta al servidor, como el select
     * (DUI-6): el método llega a Alpine, el buscador se enciende aunque no se
     * pida y espera 250 ms entre teclas. Sin él, todo sigue en el navegador.
     */
    public function test_search_using_pregunta_al_servidor(): void
    {
        $html = $this->render('<x-zygma-fold :options="[]" search-using="buscarProveedores" :searchable="false" />');

        $this->assertStringContainsString("searchUsing: 'buscarProveedores'", $html);
        $this->assertStringContainsString('x-model.debounce.250ms="search"', $html);
        $this->assertStringContainsString(__('zygma-ui::fold.type_to_search'), $html);

        $sinElla = $this->render('<x-zygma-fold :options="[]" />');

        $this->assertStringContainsString('searchUsing: null', $sinElla);
        $this->assertStringContainsString('x-model="search"', $sinElla);
    }

    /**
     * Escape pasa por `escape()`, que solo lo corta con la lista abierta:
     * cerrado tiene que llegar al diálogo o al slide que contiene el pliegue.
     */
    public function test_escape_solo_se_corta_con_la_lista_abierta(): void
    {
        $html = $this->render('<x-zygma-fold :options="[\'a\' => \'A\']" />');

        $this->assertStringNotContainsString('keydown.escape.stop', $html);
        $this->assertStringContainsString('@keydown.escape="escape($event)"', $html);
    }

    /** `$errors` lo comparte un middleware con `View::share`; se imita igual. */
    private function conError(string $campo, string $blade): string
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag([$campo => ['Elige una marca.']]));

        View::share('errors', $bolsa);

        try {
            return $this->render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }
    }

    /**
     * Un `wire:model` con modificadores encadenados va al elemento de Alpine,
     * una sola vez. Antes se quedaba en la raíz, bajo `wire:ignore`, y el
     * pliegue no se enlazaba.
     */
    public function test_un_wire_model_con_modificadores_encadenados_llega_al_enlace(): void
    {
        $blade = '<x-zygma-fold wire:model.live.debounce.300ms="marca" :options="[\'a\' => \'A\']" />';
        $html = $this->render($blade);

        $this->assertSame(1, substr_count($html, 'wire:model.live.debounce.300ms="marca"'));
        $this->assertMatchesRegularExpression('/x-data="zygmaFold\(.*?wire:model\.live\.debounce\.300ms="marca"/s', $html);
        $this->assertStringContainsString('id="zygma-fold-marca-btn"', $html);
        $this->assertStringContainsString('border-danger', $this->conError('marca', $blade));
    }
}
