<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-select>` se comprueba por lo que renderiza: cómo aplana el
 * catálogo, qué papel ARIA declara y qué no deja escapar sin escapar.
 */
class SelectTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return Blade::render($blade, $data);
    }

    /**
     * El catálogo ya aplanado, tal como lo lee Alpine del `<script>` hijo. Se
     * decodifica y no se busca como subcadena: lo que aquí se prueba es la
     * forma de la lista, no cómo escapa `@json`.
     *
     * @return array<int, array{value: string, label: string, group: string|null}>
     */
    private function optionsOf(string $html): array
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" data-zygma-select-options>(.*?)<\/script>/s', $html, $m));

        return json_decode($m[1], associative: true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_declara_el_combobox_y_su_lista(): void
    {
        $html = $this->render('<x-zygma-select label="Banco" />');

        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('aria-haspopup="listbox"', $html);
        $this->assertStringContainsString('Banco', $html);
    }

    /**
     * En una barra no cabe el rótulo, y el nombre llega con `aria-label` o
     * `aria-labelledby`. Va al combobox, que es lo que el lector de pantalla
     * enfoca: en la raíz no nombra nada, y el campo se anunciaba por su
     * placeholder.
     */
    public function test_el_nombre_sin_rotulo_llega_al_combobox(): void
    {
        $this->assertMatchesRegularExpression('/<button[^>]*role="combobox"[^>]*aria-label="Persona"/', $this->render('<x-zygma-select aria-label="Persona" :options="[]" />'));
        $this->assertMatchesRegularExpression('/<button[^>]*role="combobox"[^>]*aria-labelledby="filtros"/', $this->render('<x-zygma-select aria-labelledby="filtros" :options="[]" />'));
        $this->assertDoesNotMatchRegularExpression('/<div wire:ignore.self[^>]*aria-label/', $this->render('<x-zygma-select aria-label="Persona" :options="[]" />'));
    }

    /**
     * El `for` de la etiqueta y el `id` del botón tienen que ser el mismo, o
     * pulsar la etiqueta no abre nada. Dos selects en la misma página no
     * pueden compartirlo.
     */
    /**
     * Sin Livewire también se enlaza: `x-model` va al mismo elemento que el
     * `x-modelable`, que es donde Alpine lo busca. Si se queda fuera, el campo
     * enseña el placeholder aunque el estado del padre tenga valor.
     */
    /**
     * Escape pasa por `escape()`, que sólo lo corta con la lista abierta: la
     * celda de una tabla que lo contiene deshace con él. Y también desde el
     * panel, que está teletransportado y no sube a la raíz (DUI-33).
     */
    public function test_escape_solo_se_corta_con_la_lista_abierta(): void
    {
        $html = $this->render('<x-zygma-select :options="[]" searchable />');

        $this->assertStringNotContainsString('keydown.escape.stop', $html);
        $this->assertSame(2, substr_count($html, '@keydown.escape="escape($event)"'));
        $this->assertMatchesRegularExpression('/x-ref="panel"\s+@keydown\.escape="escape\(\$event\)"/', $html);
    }

    public function test_x_model_llega_al_elemento_modelable(): void
    {
        $html = $this->render('<x-zygma-select x-model="pais" :options="[]" />');

        $this->assertMatchesRegularExpression('/x-modelable="model"\s+x-model="pais"/', $html);
    }

    public function test_cada_campo_recibe_un_identificador_propio(): void
    {
        preg_match_all('/id="([^"]+)-btn"/', $this->render('<x-zygma-select label="A" /><x-zygma-select label="B" />'), $m);

        $this->assertCount(2, $m[1]);
        $this->assertNotSame($m[1][0], $m[1][1]);

        $html = $this->render('<x-zygma-select id="banco" label="Banco" />');
        $this->assertStringContainsString('for="banco-btn"', $html);
        $this->assertStringContainsString('id="banco-btn"', $html);
        $this->assertStringContainsString('aria-controls="banco-list"', $html);
    }

    /**
     * Las opciones se aplanan en PHP y cada hija se queda con el rótulo de su
     * grupo: la lista plana es la que recorre el teclado.
     */
    public function test_aplana_los_grupos_y_guarda_a_que_grupo_pertenece_cada_opcion(): void
    {
        $html = $this->render('<x-zygma-select :options="$options" />', [
            'options' => [
                ['label' => 'América', 'options' => [
                    ['value' => 'mx', 'label' => 'México'],
                    ['value' => 'ar', 'label' => 'Argentina'],
                ]],
                ['value' => 'es', 'label' => 'España'],
            ],
        ]);

        $this->assertSame([
            ['value' => 'mx', 'label' => 'México', 'group' => 'América'],
            ['value' => 'ar', 'label' => 'Argentina', 'group' => 'América'],
            // La suelta conserva su sitio en la misma lista, sin grupo.
            ['value' => 'es', 'label' => 'España', 'group' => null],
        ], $this->optionsOf($html));
    }

    /**
     * Si el catálogo volviera al `x-data`, cada render de Livewire que lo
     * cambie —un conteo, una foto— reiniciaría el componente, y el
     * `x-modelable` subiría un null que vacía la propiedad (DUI-18). El
     * `x-data` no puede depender de las opciones.
     */
    public function test_el_x_data_no_cambia_con_el_catalogo(): void
    {
        $xData = fn (array $options): string => preg_match('/x-data="([^"]*)"/', $this->render('<x-zygma-select id="fijo" :options="$options" />', ['options' => $options]), $m) ? $m[1] : '';

        $this->assertNotSame('', $xData([]));
        $this->assertSame($xData([['value' => 'a', 'label' => 'admin 193']]), $xData([['value' => 'a', 'label' => 'admin 194']]));
    }

    /**
     * Con `search-using` el buscador va implícito, espera a que se deje de
     * escribir antes de preguntar, y el método llega a Alpine por su nombre.
     */
    public function test_search_using_busca_en_el_servidor(): void
    {
        $html = $this->render('<x-zygma-select search-using="buscarPersonas" />');

        $this->assertStringContainsString('searchUsing: \'buscarPersonas\'', $html);
        $this->assertStringContainsString('x-model.debounce.250ms="search"', $html);
        $this->assertStringContainsString('x-ref="search"', $html);

        $local = $this->render('<x-zygma-select searchable />');
        $this->assertStringContainsString('searchUsing: null', $local);
        $this->assertStringContainsString(' x-model="search"', $local);
    }

    /**
     * Con buscador, el vacío lleva el visor y el dibujo plano, y su hoja va
     * una sola vez y fuera del panel: lo que va dentro de un x-teleport no
     * trae estilo.
     */
    public function test_el_vacio_del_buscador_lleva_el_dibujo_y_su_hoja_va_fuera_del_panel(): void
    {
        $html = $this->render('<x-zygma-select searchable /><x-zygma-select search-using="buscar" />');

        $this->assertSame(1, substr_count($html, '--zygma-empty-luz:'));
        $this->assertLessThan(strpos($html, 'x-teleport'), strpos($html, '--zygma-empty-luz:'));
        $this->assertSame(4, substr_count($html, 'data-cause="'));
        $this->assertStringContainsString('data-cause="filter"', $html);
        $this->assertSame(8, substr_count($html, 'class="zygma-empty-esquina '));

        $this->assertStringNotContainsString('zygma-empty', $this->render('<x-zygma-select />'));
    }

    /**
     * Un rótulo es texto de la aplicación y llega al DOM: si se imprimiera sin
     * escapar, cada consumidor del paquete heredaría el XSS (DUI-2).
     */
    public function test_escapa_lo_que_le_pasan(): void
    {
        $html = $this->render('<x-zygma-select :label="$label" :options="$options" />', [
            'label' => '<script>alert(1)</script>',
            'options' => [['value' => 'x', 'label' => '</script><img onerror=alert(1)>']],
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img onerror', $html);
    }

    public function test_el_asterisco_de_obligatorio_no_se_lee_dos_veces(): void
    {
        $html = $this->render('<x-zygma-select label="Banco" required />');

        // El asterisco es decorativo; quien informa es el rótulo de al lado,
        // que además se traduce —un lector que anuncia «asterisco» no informa.
        $this->assertStringContainsString('aria-hidden="true">*', $html);
        $this->assertStringContainsString('sr-only">(required)', $html);

        $this->app->setLocale('es');
        $this->assertStringContainsString('sr-only">(obligatorio)', $this->render('<x-zygma-select label="Banco" required />'));
    }

    public function test_el_obligatorio_no_ofrece_vaciarlo(): void
    {
        $this->assertStringContainsString('@click.stop="clear()"', $this->render('<x-zygma-select />'));
        $this->assertStringNotContainsString('@click.stop="clear()"', $this->render('<x-zygma-select required />'));
    }

    /**
     * El icono de la opción, SVG ya resuelto en el servidor, llega en el
     * catálogo y se pinta con `x-html` en la elegida y en cada fila, como en el
     * combobox. En el disparador sigue al tamaño del campo; en la lista no,
     * porque la lista mide lo mismo en todos.
     */
    public function test_cada_opcion_puede_traer_su_icono(): void
    {
        $svg = '<svg class="size-4"><path d="M0 0"/></svg>';
        $html = $this->render('<x-zygma-select :options="$options" />', ['options' => [['value' => 'pareja', 'label' => 'Pareja', 'icon' => $svg]]]);

        $this->assertSame($svg, $this->optionsOf($html)[0]['icon']);
        $this->assertMatchesRegularExpression('/x-if="!multiple && chosenOption && chosenOption\.icon">\s*<span class="[^"]*\[&amp;&gt;svg\]:size-4[^"]*" aria-hidden="true" x-html="chosenOption\.icon"/', $html);
        $this->assertMatchesRegularExpression('/x-if="item\.icon">\s*<span class="[^"]*\[&>svg\]:size-4[^"]*" aria-hidden="true" x-html="item\.icon"/', $html);

        $this->assertStringContainsString('[&amp;&gt;svg]:size-3.5" aria-hidden="true" x-html="chosenOption.icon"', $this->render('<x-zygma-select size="sm" />'));
    }

    /**
     * La descripción de una opción viaja en el catálogo y sale bajo el rótulo
     * con `x-text`, no con `x-html` como el icono: viene de la base, de lo que
     * escribió alguien, y no puede abrir marcado.
     */
    public function test_cada_opcion_puede_traer_su_descripcion_como_texto(): void
    {
        $html = $this->render('<x-zygma-select :options="$options" />', ['options' => [
            ['value' => 'tasa', 'label' => 'Tasa', 'description' => 'Interés anual <b>fijo</b>'],
        ]]);

        $this->assertSame('Interés anual <b>fijo</b>', $this->optionsOf($html)[0]['description']);
        $this->assertMatchesRegularExpression('/<span x-show="item\.description" class="[^"]*text-xs[^"]*" x-text="item\.description"><\/span>/', $html);
        $this->assertStringNotContainsString('x-html="item.description"', $html);
    }

    /**
     * Deshabilitado, el disparador es un `<button disabled>` nativo: no recibe
     * el clic ni el foco, así que tampoco las flechas ni Enter. Y no ofrece
     * vaciarlo: un campo bloqueado no se cambia, tampoco a nada.
     */
    public function test_deshabilitado_el_disparador_no_abre_ni_se_vacia(): void
    {
        $disparador = function (string $blade): string {
            $this->assertSame(1, preg_match('/<button\s+type="button"\s+id="[^"]+-btn".*?>/s', $this->render($blade), $m));

            return $m[0];
        };

        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $disparador('<x-zygma-select disabled />'));
        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $disparador('<x-zygma-select :disabled="true" />'));
        $this->assertDoesNotMatchRegularExpression('/\sdisabled[\s>]/', $disparador('<x-zygma-select :disabled="false" />'));

        $this->assertStringNotContainsString('@click.stop="clear()"', $this->render('<x-zygma-select disabled />'));
    }

    public function test_el_multiple_llega_al_componente_de_alpine(): void
    {
        $this->assertStringContainsString('multiple: true', $this->render('<x-zygma-select multiple />'));
        $this->assertStringContainsString('searchable: true', $this->render('<x-zygma-select searchable />'));
        $this->assertStringContainsString('x-ref="search"', $this->render('<x-zygma-select searchable />'));
        $this->assertStringNotContainsString('x-ref="search"', $this->render('<x-zygma-select />'));
    }

    /**
     * El CSS y el JS viajan con el componente, inyectados una sola vez por
     * página: ninguna aplicación que instale el paquete toca su Vite.
     */
    public function test_inyecta_su_css_y_su_js_una_sola_vez(): void
    {
        $html = $this->render('<x-zygma-select /><x-zygma-select />');

        $this->assertSame(1, substr_count($html, '.zygma-select-field'));
        $this->assertSame(1, substr_count($html, 'Alpine.data('));
        $this->assertSame(2, substr_count($html, 'role="combobox"'));
    }

    /**
     * El paquete no trae paleta: sus clases se apoyan en los tokens `--ui-*`
     * de la aplicación. Si alguna vuelve a llevar un color escrito a mano, la
     * extracción deja de ser portable (DUI-1).
     */
    public function test_su_css_toma_el_color_de_los_tokens_de_la_aplicacion(): void
    {
        $css = app('zygma-ui.select-styles');

        foreach (['--ui-panel-grad-amber', '--ui-option-active', '--ui-primary-500', '--ui-danger'] as $token) {
            $this->assertStringContainsString($token, $css);
        }
    }

    /** `sm` baja el disparador a 32 px y sus iconos al trazo fino. */
    public function test_el_tamano_sm_baja_el_disparador_a_32_px(): void
    {
        $chico = $this->render('<x-zygma-select size="sm" :options="[]" />');
        $normal = $this->render('<x-zygma-select :options="[]" />');

        $this->assertMatchesRegularExpression('/zygma-select-field flex h-8 rounded-lg/', $chico);
        $this->assertStringContainsString('stroke-width="1.5"', $chico);
        $this->assertMatchesRegularExpression('/zygma-select-field flex h-9 rounded-md/', $normal);
        $this->assertStringNotContainsString('stroke-width="1.5"', $normal);
    }

    /**
     * El `class` llega a la raíz, y un ancho en él gana al de siempre: antes
     * la raíz era `w-full` fija y el `class` se perdía.
     */
    public function test_el_class_llega_a_la_raiz_y_su_ancho_gana(): void
    {
        $this->assertMatchesRegularExpression('/<div wire:ignore.self class="w-44 shrink-0">/', $this->render('<x-zygma-select class="w-44 shrink-0" :options="[]" />'));
        $this->assertMatchesRegularExpression('/<div wire:ignore.self class="w-full">/', $this->render('<x-zygma-select :options="[]" />'));
    }

    /** `xs` baja el disparador a 28 px, como el botón `xs`, con el trazo fino (DUI-15). */
    public function test_el_tamano_xs_baja_el_disparador_a_28_px(): void
    {
        $html = $this->render('<x-zygma-select size="xs" :options="[]" />');

        $this->assertMatchesRegularExpression('/zygma-select-field flex h-7 rounded-md px-2 /', $html);
        $this->assertMatchesRegularExpression('/zygma-select-field[^"]*text-\[13px\]/', $html);
        $this->assertStringContainsString('stroke-width="1.5"', $html);
    }

    /** El panel sale al `body`, anclado al disparador, y un clic dentro no lo cierra. */
    public function test_el_panel_sale_al_body(): void
    {
        $html = $this->render('<x-zygma-select :options="[]" />');

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('x-anchor.fixed.bottom-start.offset.6="open && { getBoundingClientRect', $html);
        $this->assertStringContainsString('if (! $refs.panel?.contains($event.target)) close()', $html);
    }

    /**
     * El id sale del dato: uno al azar cambiaba en cada render, el morph de
     * Livewire tomaba el campo por otro y lo reemplazaba, y con `.live` se
     * perdía el foco a media escritura.
     */
    public function test_el_id_es_el_mismo_en_cada_render(): void
    {
        $this->assertStringContainsString('id="zygma-select-formaccount-btn"', Blade::render('<x-zygma-select wire:model.live="form.account" />'));
        $this->assertStringContainsString('id="zygma-select-formaccount-btn"', Blade::render('<x-zygma-select wire:model.live="form.account" />'));
    }

    /** `$errors` lo comparte un middleware con `View::share`; se imita igual. */
    private function conError(string $campo, string $blade): string
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag([$campo => ['Elige un estado.']]));

        View::share('errors', $bolsa);

        try {
            return $this->render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }
    }

    /**
     * En Livewire 4 encadenar modificadores es lo normal. Buscar el enlace por
     * nombre exacto lo dejaba fuera: el campo quedaba sin enlazar y con un id
     * al azar.
     */
    public function test_un_wire_model_con_modificadores_encadenados_llega_al_enlace(): void
    {
        $html = $this->render('<x-zygma-select wire:model.live.debounce.300ms="filtro" />');

        $this->assertStringContainsString('wire:model.live.debounce.300ms="filtro"', $html);
        $this->assertStringContainsString('id="zygma-select-filtro-btn"', $html);
        $this->assertStringContainsString('Elige un estado.', $this->conError('filtro', '<x-zygma-select wire:model.live.debounce.300ms="filtro" />'));
    }

    /** Con `x-model` no hay nombre de dato: un error de otro campo no es suyo. */
    public function test_con_x_model_no_pinta_el_error_de_otro_campo(): void
    {
        $this->assertStringNotContainsString('Elige un estado.', $this->conError('otro', '<x-zygma-select x-model="borrador" />'));
    }

    /**
     * La acción del pie (DUI-71) va dentro del panel y después del listbox:
     * dentro, para leer `search` y viajar con el panel al `body`; después,
     * para no ser una opción que se marque o que la búsqueda esconda.
     */
    public function test_la_accion_va_en_el_panel_despues_de_la_lista(): void
    {
        $html = preg_replace('/<style[^>]*>.*?<\/style>/s', '', $this->render(<<<'BLADE'
            <x-zygma-select :options="[]" searchable>
                <x-slot:action><button type="button">Agregar un parentesco</button></x-slot:action>
            </x-zygma-select>
            BLADE));

        $lista = strpos($html, '</ul>', strpos($html, 'role="listbox"'));
        $accion = strpos($html, 'x-ref="accion"');

        $this->assertNotFalse($accion);
        $this->assertGreaterThan(strpos($html, 'x-ref="panel"'), $lista);
        $this->assertGreaterThan($lista, $accion);
        // Antes de los chips de lo elegido, lo primero que va fuera del panel.
        $this->assertLessThan(strpos($html, 'x-show="multiple && count"'), $accion);
        $this->assertStringContainsString('Agregar un parentesco', substr($html, $accion));
    }

    public function test_sin_accion_no_hay_pie(): void
    {
        $this->assertStringNotContainsString('x-ref="accion"', $this->render('<x-zygma-select :options="[]" />'));
    }

    /**
     * Las opciones salen del orden de Tab: se recorren con las flechas, y Tab
     * salta del buscador a la acción sin pasar por cada una.
     */
    public function test_las_opciones_no_entran_en_el_orden_de_tab(): void
    {
        $this->assertMatchesRegularExpression('/role="option"\s+tabindex="-1"/', $this->render('<x-zygma-select :options="[]" />'));
    }
}
