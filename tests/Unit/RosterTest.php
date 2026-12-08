<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-roster>` falla en silencio por tres sitios: a qué elemento va cada
 * atributo —`wire:model` a los controles y la clase al contenedor—, de dónde
 * sale el nombre del campo con error, y qué texto alimenta al buscador.
 *
 * Ninguno de los tres se ve mirando la página: la lista sale entera y con
 * buena cara, y lo que no funciona es el enlace, el error o la búsqueda.
 */
class RosterTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade, $data));
    }

    /** Lo que va dentro de un atributo sale escapado; se busca sobre el texto. */
    private function texto(string $html): string
    {
        return html_entity_decode($html, ENT_QUOTES);
    }

    /**
     * `$errors` no se pasa como dato: un componente anónimo no ve el ámbito de
     * la vista que lo monta. En producción lo comparte un middleware del grupo
     * `web` con `View::share`, y eso es lo que se imita aquí.
     */
    private function conError(string $campo, string $blade): string
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag([$campo => ['Elige a alguien.']]));

        View::share('errors', $bolsa);

        try {
            return $this->render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }
    }

    /** El catálogo llega de dos formas y las dos tienen que dar las mismas filas. */
    public function test_aplana_la_lista_plana_y_la_agrupada(): void
    {
        $plana = $this->render('<x-zygma-roster :options="$o" />', ['o' => [
            ['value' => 1, 'label' => 'Ana'],
            ['value' => 2, 'label' => 'Beto'],
        ]]);

        $agrupada = $this->render('<x-zygma-roster :options="$o" />', ['o' => [
            ['label' => 'Familia', 'options' => [
                ['value' => 1, 'label' => 'Ana'],
                ['value' => 2, 'label' => 'Beto'],
            ]],
        ]]);

        foreach ([$plana, $agrupada] as $html) {
            $this->assertSame(2, substr_count($html, 'type="radio"'));
            $this->assertStringContainsString('value="1"', $html);
            $this->assertStringContainsString('Ana', $html);
        }

        // El encabezado es lo único que las separa, y sólo lo trae la agrupada.
        $this->assertStringContainsString('zygma-roster-grupo', $agrupada);
        $this->assertStringNotContainsString('zygma-roster-grupo', $plana);
    }

    /**
     * `wire:model` va a los controles, que es donde Livewire lo entiende, y la
     * clase al contenedor. Si se cruzan, el enlace deja de funcionar sin que
     * nada falle: es exactamente el fallo que este caso existe para atrapar.
     */
    public function test_los_atributos_de_livewire_van_a_los_controles_y_el_resto_al_contenedor(): void
    {
        $html = $this->render('<x-zygma-roster wire:model.live="quien" class="mia" :options="[1 => \'Ana\']" />');

        $this->assertMatchesRegularExpression('/<input[^>]*wire:model\.live="quien"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*mia/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div[^>]*wire:model/', $html);
    }

    /**
     * Sin `wire:model` no hay campo, y `MessageBag::has(null)` no responde
     * «¿tiene error este campo?» sino «¿hay algún error?». Sin la guarda, una
     * lista decorativa se pinta el error de otro campo debajo.
     */
    public function test_el_error_de_otro_campo_no_se_cuela_cuando_no_hay_wire_model(): void
    {
        $html = $this->conError('otro', '<x-zygma-roster :options="[1 => \'Ana\']" />');

        $this->assertStringNotContainsString('Elige a alguien.', $html);
        $this->assertStringNotContainsString('zygma-roster-error', $html);
    }

    /**
     * El nombre del campo sale de las tres variantes. Con `.live` o `.blur` se
     * quedaba vacío, que es el caso de arriba disfrazado: el componente sí
     * está enlazado y aun así no encuentra su error.
     *
     * @return array<int, array{0: string}>
     */
    public static function variantesDelModelo(): array
    {
        return [['wire:model'], ['wire:model.live'], ['wire:model.blur']];
    }

    #[DataProvider('variantesDelModelo')]
    public function test_el_campo_del_error_sale_de_las_tres_variantes_de_wire_model(string $variante): void
    {
        $html = $this->conError('quien', '<x-zygma-roster '.$variante.'="quien" :options="[1 => \'Ana\']" />');

        $this->assertStringContainsString('Elige a alguien.', $html);
        $this->assertStringContainsString('zygma-roster-error', $html);
    }

    /**
     * La cara la pinta `<x-zygma-avatar>`, una por fila, y le llegan los datos
     * de su opción. Lo que se comprueba aquí es el reparto, no la precedencia
     * entre retrato, icono e inicial: eso vive en `AvatarTest`, que es donde
     * está escrito.
     */
    public function test_cada_fila_le_pasa_su_cara_al_avatar(): void
    {
        $html = $this->render('<x-zygma-roster :options="$o" />', ['o' => [
            ['value' => 1, 'label' => 'Ana', 'image' => '/ana.jpg'],
            ['value' => 2, 'label' => 'Beto', 'icon' => new HtmlString('<svg id="si"></svg>')],
            ['value' => 3, 'label' => 'carla'],
        ]]);

        $this->assertSame(3, substr_count($html, 'zygma-avatar '));

        $this->assertStringContainsString('<img src="/ana.jpg"', $html);
        $this->assertStringContainsString('id="si"', $html);
        $this->assertMatchesRegularExpression('/zygma-avatar[^>]*>\s*C\s*</', $html);

        // Y en el tamaño de la fila, que es lo que ata las dos geometrías.
        $this->assertSame(3, substr_count($html, 'zygma-avatar-md'));
    }

    /** `square` no se queda en el roster: viaja a cada cara. */
    public function test_square_llega_hasta_las_caras(): void
    {
        $html = $this->render('<x-zygma-roster square :options="[1 => \'Ana\', 2 => \'Beto\']" />');

        $this->assertSame(2, substr_count($html, 'zygma-avatar-cuadrada'));
    }

    /**
     * Se busca por todo lo que se ve. Quien escribe «hermana» está buscando
     * por la línea de debajo, no por el nombre, y con el índice hecho sólo del
     * nombre la lista se queda vacía sin decir por qué.
     */
    public function test_se_busca_por_la_nota_y_la_etiqueta_y_no_solo_por_el_nombre(): void
    {
        $html = $this->texto($this->render('<x-zygma-roster :options="$o" />', ['o' => [
            ['value' => 1, 'label' => 'Ana', 'note' => 'Hermana', 'tag' => 'Familia'],
        ]]));

        $this->assertStringContainsString('ana hermana familia', $html);
    }

    /**
     * El encabezado se esconde con sus filas. Buscar «ana» y dejar «TRABAJO»
     * colgando sin nadie debajo dice que hay resultados donde no los hay.
     */
    public function test_el_encabezado_del_grupo_se_esconde_con_sus_filas(): void
    {
        $html = $this->texto($this->render('<x-zygma-roster :options="$o" />', ['o' => [
            ['label' => 'Familia', 'options' => [['value' => 1, 'label' => 'Ana']]],
            ['label' => 'Trabajo', 'options' => [['value' => 2, 'label' => 'Beto']]],
        ]]));

        $this->assertSame(2, preg_match_all('/zygma-roster-grupo" x-show="JSON\.parse\(\'([^\']*)\'\)/', $html, $indices));

        // Cada encabezado mira a los suyos y a nadie más.
        $this->assertStringContainsString('ana', $indices[1][0]);
        $this->assertStringNotContainsString('beto', $indices[1][0]);
        $this->assertStringContainsString('beto', $indices[1][1]);
        $this->assertStringNotContainsString('ana', $indices[1][1]);
    }

    /** Con `multiple` el valor viaja como array, y eso son casillas. */
    public function test_multiple_cambia_los_radios_por_casillas(): void
    {
        $uno = $this->render('<x-zygma-roster :options="[1 => \'Ana\']" />');
        $varios = $this->render('<x-zygma-roster multiple :options="[1 => \'Ana\']" />');

        $this->assertStringContainsString('type="radio"', $uno);
        $this->assertMatchesRegularExpression('/role="radiogroup"/', $uno);

        $this->assertStringContainsString('type="checkbox"', $varios);
        $this->assertMatchesRegularExpression('/name="[^"]+\[\]"/', $varios);
    }

    /**
     * El alto lo manda `rows` y no el catálogo: es lo que impide que buscar
     * mueva lo que hay debajo de la lista.
     */
    public function test_el_alto_sale_de_rows_y_no_del_catalogo(): void
    {
        $dos = $this->render('<x-zygma-roster :rows="4" :options="[1 => \'Ana\', 2 => \'Beto\']" />');
        $muchos = $this->render('<x-zygma-roster :rows="4" :options="$o" />', [
            'o' => array_map(fn (int $i): array => ['value' => $i, 'label' => "N$i"], range(1, 40)),
        ]);

        foreach ([$dos, $muchos] as $html) {
            $this->assertStringContainsString('--zygma-roster-alto: 14rem', $html);
        }
    }

    /**
     * Sin `id` cada lista inventa el suyo: con un `name` compartido, dos
     * rosters en la misma pantalla se roban la selección.
     */
    public function test_dos_rosters_sin_id_no_comparten_la_seleccion(): void
    {
        $html = $this->render('<x-zygma-roster :options="[1 => \'Ana\']" /><x-zygma-roster :options="[1 => \'Ana\']" />');

        preg_match_all('/name="([^"]+)"/', $html, $nombres);

        $this->assertCount(2, $nombres[1]);
        $this->assertNotSame($nombres[1][0], $nombres[1][1]);
    }

    /**
     * Dos vacíos distintos y a propósito: el catálogo que llega sin nadie no
     * es lo mismo que el buscador que no encuentra a nadie, y decirlo con la
     * misma frase manda a buscar un error donde no lo hay.
     */
    public function test_el_catalogo_vacio_y_la_busqueda_sin_resultados_dicen_cosas_distintas(): void
    {
        $sinNadie = $this->render('<x-zygma-roster :options="[]" />');
        $conGente = $this->render('<x-zygma-roster :options="[1 => \'Ana\']" />');

        $this->assertStringContainsString(__('zygma-ui::roster.empty'), $sinNadie);
        $this->assertStringNotContainsString(__('zygma-ui::roster.no_matches'), $sinNadie);

        $this->assertStringContainsString(__('zygma-ui::roster.no_matches'), $conGente);
        $this->assertStringNotContainsString(__('zygma-ui::roster.empty'), $conGente);
    }

    /**
     * El alto de la fila está escrito dos veces —en la hoja y en la cuenta que
     * hace el componente— y tienen que decir lo mismo. Separados, `rows` deja
     * de ser una promesa: medido en el navegador con la fila creciendo a 60px
     * por el `line-height` de la aplicación, `rows="3"` recortaba la tercera
     * fila por abajo y nada fallaba.
     */
    public function test_el_alto_de_la_fila_y_la_cuenta_de_rows_dicen_lo_mismo(): void
    {
        $hoja = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-roster.css');
        $vista = (string) file_get_contents(__DIR__.'/../../resources/views/components/zygma-roster.blade.php');

        $this->assertSame(1, preg_match('/\.zygma-roster-fila\s*\{[^}]*height:\s*([\d.]+)rem/s', $hoja, $enLaHoja));
        $this->assertSame(1, preg_match('/\$alto = max\(1, \(float\) \$rows\) \* ([\d.]+);/', $vista, $enLaCuenta));

        $this->assertSame(
            $enLaHoja[1],
            $enLaCuenta[1],
            'la fila mide una cosa en la hoja y otra en la cuenta de `rows`'
        );
    }

    /** Y ese alto es el que sale en el estilo, multiplicado por `rows`. */
    public function test_el_alto_declarado_es_rows_por_la_fila(): void
    {
        $html = $this->render('<x-zygma-roster :rows="3" :options="[1 => \'Ana\']" />');

        $this->assertStringContainsString('--zygma-roster-alto: 10.5rem', $html);
    }

    /** Con modificadores encadenados el error se busca por el nombre del dato. */
    public function test_pinta_el_error_con_un_wire_model_encadenado(): void
    {
        $html = $this->conError('persona', '<x-zygma-roster wire:model.live.debounce.300ms="persona" :options="[1 => \'Ana\']" />');

        $this->assertStringContainsString('Elige a alguien.', $html);
    }

    /**
     * El HTML no sabe decir «al menos una casilla»: `required` en cada una
     * obliga a marcarlas todas. Con `multiple` lo valida el servidor; con
     * radios, `required` sí significa «una».
     */
    public function test_multiple_required_no_obliga_a_marcar_todas(): void
    {
        $varias = $this->render('<x-zygma-roster multiple required :options="[1 => \'Ana\', 2 => \'Beto\']" />');
        $una = $this->render('<x-zygma-roster required :options="[1 => \'Ana\', 2 => \'Beto\']" />');

        $this->assertSame(0, preg_match_all('/<input[^>]*\brequired\b/', $varias));
        $this->assertSame(2, preg_match_all('/<input[^>]*\brequired\b/', $una));
    }
}
