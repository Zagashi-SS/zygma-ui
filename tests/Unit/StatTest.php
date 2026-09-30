<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-stat>` es casi todo marcado, así que lo que se vigila es lo que se
 * rompe en silencio: que las clases de tamaño y tono estén escritas enteras
 * —Tailwind no resuelve una interpolación— y que un dato sin tono no se tiña.
 */
class StatTest extends TestCase
{
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade));
    }

    public function test_el_rotulo_y_el_valor_salen_en_ese_orden(): void
    {
        $html = $this->marcado('<x-zygma-stat label="Saldo">$12,480.00</x-zygma-stat>');

        $this->assertSame(1, preg_match('/zygma-stat-rotulo.*?Saldo.*?zygma-stat-valor.*?\$12,480\.00/s', $html));
    }

    /** @return array<string, array{string, string}> */
    public static function medidas(): array
    {
        return [
            'pequeño' => ['size="sm"', 'text-sm'],
            'normal' => ['', 'text-base'],
            'grande' => ['size="lg"', 'text-lg'],
            'enorme' => ['size="xl"', 'text-2xl'],
        ];
    }

    #[DataProvider('medidas')]
    public function test_los_cuatro_tamanos_son_clases_enteras(string $prop, string $clase): void
    {
        $this->assertMatchesRegularExpression(
            '/zygma-stat-valor[^"]*\b'.preg_quote($clase, '/').'\b/',
            $this->marcado('<x-zygma-stat label="A" '.$prop.'>1</x-zygma-stat>')
        );
    }

    /**
     * Sin tono el valor hereda el color del texto. Es la regla D18: un dato
     * que no es bueno ni malo no se tiñe, y teñirlo prometería una semántica
     * que el dominio no tiene.
     */
    public function test_sin_tono_el_valor_no_se_tine(): void
    {
        $html = $this->marcado('<x-zygma-stat label="Parentesco" :mono="false">Papá</x-zygma-stat>');

        foreach (['text-success', 'text-warning', 'text-danger', 'text-info'] as $clase) {
            $this->assertStringNotContainsString($clase, $html);
        }
    }

    public function test_el_tono_es_una_clase_semantica_y_no_de_la_paleta(): void
    {
        $html = $this->marcado('<x-zygma-stat label="Disponible" tone="danger">-$120.00</x-zygma-stat>');

        $this->assertStringContainsString('text-danger', $html);
        // la app de origen lo escribía con `text-red-400`, que es paleta y no estado.
        $this->assertStringNotContainsString('text-red-', $html);
    }

    /** Las cifras van en monoespaciada de ancho fijo; el texto, no. */
    public function test_la_monoespaciada_se_apaga_para_un_valor_de_texto(): void
    {
        $this->assertStringContainsString('font-mono tabular-nums', $this->marcado('<x-zygma-stat label="A">15</x-zygma-stat>'));
        $this->assertStringNotContainsString('font-mono', $this->marcado('<x-zygma-stat label="A" :mono="false">Papá</x-zygma-stat>'));
    }

    public function test_la_nota_solo_sale_cuando_la_hay(): void
    {
        $this->assertStringContainsString('Septiembre', $this->marcado('<x-zygma-stat label="Corte" note="Septiembre">15</x-zygma-stat>'));
        $this->assertStringNotContainsString('zygma-stat-nota', $this->marcado('<x-zygma-stat label="Corte">15</x-zygma-stat>'));
    }

    /** La clase que pone quien lo usa va al bloque, que es lo que se coloca. */
    public function test_la_clase_va_al_bloque(): void
    {
        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*flex-1/', $this->marcado('<x-zygma-stat label="A" class="flex-1">1</x-zygma-stat>'));
    }

    /**
     * La hoja va en `@layer components`, y eso no es cosmética.
     *
     * Sin la capa, `.zygma-stat-valor` y `.text-danger` empatan en
     * especificidad y gana la que quede más abajo en el documento: esta, que
     * se inyecta en el cuerpo. El `tone` llegaba al marcado y no se veía —los
     * cinco valores salían del mismo color— y ningún aserto sobre el HTML lo
     * detecta, porque el HTML era correcto.
     */
    public function test_la_hoja_cede_ante_las_utilidades(): void
    {
        $hoja = (string) file_get_contents(__DIR__.'/../../resources/css/zygma-stat.css');

        $this->assertStringContainsString('@layer components', $hoja);
        $this->assertMatchesRegularExpression('/@layer components \{.*\.zygma-stat-valor.*\}/s', $hoja);
    }

    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-stat label="A">1</x-zygma-stat><x-zygma-stat label="B">2</x-zygma-stat>');

        $this->assertSame(1, substr_count($html, '.zygma-stat-rotulo {'));
    }
}
