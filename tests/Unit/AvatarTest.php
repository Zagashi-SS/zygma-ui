<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-avatar>` decide tres cosas en silencio: qué se ve —retrato, icono o
 * inicial—, qué fondo lleva, y qué tamaño. Las tres salen bien en la página
 * aunque estén mal: una cara con el fondo equivocado sigue siendo una cara.
 */
class AvatarTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade, $data));
    }

    /**
     * La precedencia. Sin ella, una opción con retrato Y con icono pinta los
     * dos encima o pinta el que no es.
     */
    public function test_el_retorno_va_antes_que_el_icono_y_el_icono_antes_que_la_inicial(): void
    {
        $conTodo = $this->render('<x-zygma-avatar label="Ana" image="/ana.jpg" :icon="$i" />', ['i' => new HtmlString('<svg id="no"></svg>')]);
        $this->assertStringContainsString('<img src="/ana.jpg"', $conTodo);
        $this->assertStringNotContainsString('id="no"', $conTodo);

        $conIcono = $this->render('<x-zygma-avatar label="Beto" :icon="$i" />', ['i' => new HtmlString('<svg id="si"></svg>')]);
        $this->assertStringContainsString('id="si"', $conIcono);
        $this->assertStringNotContainsString('B<', $conIcono);

        $pelada = $this->render('<x-zygma-avatar label="carla" />');
        $this->assertMatchesRegularExpression('/>\s*C\s*</', $pelada);
    }

    /** Sin nombre del que sacar inicial, un interrogante y no una caja vacía. */
    public function test_sin_nombre_pinta_un_interrogante(): void
    {
        $this->assertMatchesRegularExpression('/>\s*\?\s*</', $this->render('<x-zygma-avatar />'));
    }

    /**
     * Una cuadrada sin color NO cae al degradado de marca. El naranja detrás
     * de la inicial de un banco dice «esto es nuestro», y no lo es.
     */
    public function test_la_cuadrada_sin_color_se_queda_en_el_hueco_neutro(): void
    {
        $banco = $this->render('<x-zygma-avatar square label="BBVA" />');

        $this->assertStringContainsString('zygma-avatar-hueco', $banco);
        $this->assertStringNotContainsString('zygma-avatar-marca', $banco);

        // La de una persona sí lleva la marca.
        $persona = $this->render('<x-zygma-avatar label="Ana" />');
        $this->assertStringContainsString('zygma-avatar-marca', $persona);
        $this->assertStringNotContainsString('zygma-avatar-hueco', $persona);
    }

    /**
     * `color` tiñe la inicial y deja al retrato en paz: un color de fondo
     * detrás de una foto no se ve, pero pisar el degradado sí, y ahí el
     * retrato desaparecería.
     */
    public function test_el_color_tine_la_inicial_y_no_el_retrato(): void
    {
        $conInicial = $this->render('<x-zygma-avatar label="BBVA" color="#004481" />');
        $this->assertStringContainsString('background-color: #004481', $conInicial);

        // Con color Y retrato, gana el retrato y el estilo no se escribe.
        $conRetrato = $this->render('<x-zygma-avatar label="BBVA" color="#004481" image="/bbva.png" />');
        $this->assertStringNotContainsString('background-color', $conRetrato);
        $this->assertStringNotContainsString('zygma-avatar-marca', $conRetrato);
    }

    /**
     * Los cuatro tamaños son los que la app de origen usa hoy. Uno inventado no
     * revienta: cae al de siempre, que es mejor que una cara sin medida.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public static function tamanos(): array
    {
        return [
            ['xs', 'zygma-avatar-xs'],
            ['sm', 'zygma-avatar-sm'],
            ['md', 'zygma-avatar-md'],
            ['lg', 'zygma-avatar-lg'],
            ['gigante', 'zygma-avatar-sm'],
        ];
    }

    #[DataProvider('tamanos')]
    public function test_el_tamano_sale_de_la_escala(string $pedido, string $esperado): void
    {
        $this->assertStringContainsString(
            $esperado,
            $this->render('<x-zygma-avatar label="Ana" size="'.$pedido.'" />')
        );
    }

    /**
     * La escala está escrita en la hoja y la lista de válidos en la vista.
     * Separadas, un tamaño nuevo se acepta en PHP y no pinta nada.
     */
    public function test_la_escala_de_la_hoja_y_la_de_la_vista_dicen_lo_mismo(): void
    {
        $hoja = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-avatar.css');
        $vista = (string) file_get_contents(__DIR__.'/../../resources/views/components/zygma-avatar.blade.php');

        preg_match_all('/\.zygma-avatar-(xs|sm|md|lg)\s*\{/', $hoja, $enLaHoja);
        $this->assertSame(1, preg_match("/in_array\(\\\$size, \[([^\]]+)\]/", $vista, $enLaVista));

        preg_match_all("/'([a-z]+)'/", $enLaVista[1], $declarados);

        $this->assertEqualsCanonicalizing(
            $enLaHoja[1],
            $declarados[1],
            'la hoja y la vista no conocen los mismos tamaños'
        );
    }

    /**
     * Es decorativa: el nombre va siempre al lado. Anunciarla otra vez lo dice
     * dos veces, y con el retrato lo diría con la URL del archivo.
     */
    public function test_no_la_anuncia_el_lector_de_pantalla(): void
    {
        $this->assertStringContainsString('aria-hidden="true"', $this->render('<x-zygma-avatar label="Ana" />'));
        $this->assertStringContainsString('alt=""', $this->render('<x-zygma-avatar label="Ana" image="/ana.jpg" />'));
    }

    /** La bolsa llega entera: los usos reales traen `class` y `wire:key`. */
    public function test_las_clases_de_quien_la_usa_se_suman_a_las_suyas(): void
    {
        $html = $this->render('<x-zygma-avatar label="Ana" class="ring-2 ring-canvas" />');

        $this->assertMatchesRegularExpression('/class="[^"]*zygma-avatar[^"]*ring-2 ring-canvas/', $html);
    }
}
