<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Support\Color;
use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-card>` se comprueba por lo que renderiza: lo que decide a partir
 * de un color y lo que muestra u oculta según los props.
 */
class CardTest extends TestCase
{
    private function render(string $blade): string
    {
        return Blade::render($blade);
    }

    public function test_muestra_el_nombre_del_banco_cuando_no_hay_logo(): void
    {
        $html = $this->render('<x-zygma-card bank="Banco Ejemplo" last4="4821" />');

        $this->assertStringContainsString('Banco Ejemplo', $html);
        $this->assertStringContainsString('•••• •••• •••• 4821', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_el_logo_sustituye_al_nombre(): void
    {
        $html = $this->render('<x-zygma-card bank="Banco Ejemplo" logo="/logo.svg" />');

        $this->assertStringContainsString('<img src="/logo.svg"', $html);
        // El nombre queda solo en la etiqueta accesible, no como texto visible.
        $this->assertSame(1, substr_count($html, 'Banco Ejemplo'));
    }

    public function test_un_color_claro_pide_texto_oscuro_y_uno_oscuro_texto_claro(): void
    {
        $this->assertStringContainsString('text-[#1c1b1a]', $this->render('<x-zygma-card color="#fde047" />'));
        $this->assertStringContainsString('text-white', $this->render('<x-zygma-card color="#1e3a8a" />'));
        $this->assertStringContainsString('text-white', $this->render('<x-zygma-card color="#fde047" tone="light" />'));
        // `#fff` se expande a `#ffffff`; sin esto la luminancia se calcula mal.
        $this->assertStringContainsString('text-[#1c1b1a]', $this->render('<x-zygma-card color="#fff" />'));
    }

    public function test_la_orientacion_cambia_la_proporcion_fisica(): void
    {
        $this->assertStringContainsString('aspect-ratio: 1.586', $this->render('<x-zygma-card />'));
        $this->assertStringContainsString('aspect-ratio: 0.6305', $this->render('<x-zygma-card orientation="portrait" />'));
    }

    public function test_titular_vencimiento_chip_y_sin_contacto_son_opcionales(): void
    {
        $completa = $this->render('<x-zygma-card holder="A. Jacome" expires="09/29" />');
        $this->assertStringContainsString('A. JACOME', strtoupper($completa));
        $this->assertStringContainsString('09/29', $completa);
        $this->assertStringContainsString('valid thru', $completa);
        // El chip (con sus dos degradados) y el icono sin contacto.
        $this->assertSame(2, substr_count($completa, '<svg'));
        $this->assertSame(2, substr_count($completa, '<linearGradient'));

        $pelada = $this->render('<x-zygma-card :chip="false" :contactless="false" />');
        $this->assertStringNotContainsString('valid thru', $pelada);
        $this->assertStringNotContainsString('<svg', $pelada);
    }

    public function test_la_mate_no_carga_texturas_y_un_acabado_si(): void
    {
        $mate = $this->render('<x-zygma-card />');
        $this->assertStringNotContainsString('<script', $mate);
        $this->assertStringNotContainsString('zygma-mat-', $mate);

        $metal = $this->render('<x-zygma-card finish="metal" />');
        $this->assertStringContainsString('zygma-mat-metal', $metal);
        $this->assertStringContainsString('x-zygma-material data-material="metal"', $metal);
        $this->assertStringContainsString('<script>', $metal);

        $carbon = $this->render('<x-zygma-card finish="carbon" />');
        $this->assertStringContainsString('zygma-mat-carbon', $carbon);
        $this->assertStringNotContainsString('data-material="', $carbon);

        // Un acabado desconocido es mate.
        $this->assertStringNotContainsString('zygma-mat-', $this->render('<x-zygma-card finish="oro" />'));
    }

    // `:last4="null"` no vale: @props rellena un null con el valor por defecto.
    public function test_sin_last4_no_hay_linea_de_numero(): void
    {
        $this->assertStringNotContainsString('••••', $this->render('<x-zygma-card last4="" />'));
    }

    public function test_la_tipografia_se_puede_temizar(): void
    {
        $this->assertStringContainsString('font-family: Outfit, sans-serif;', $this->render('<x-zygma-card font="Outfit, sans-serif" />'));
    }

    /**
     * Con `role="img"` los hijos no se exponen: el nombre accesible lleva
     * todo lo que la tarjeta pinta.
     */
    public function test_el_nombre_accesible_lleva_todo_lo_que_se_pinta(): void
    {
        $frente = $this->render('<x-zygma-card bank="BBVA" last4="4821" holder="Ana Torres" expires="12/28" network="Visa" />');
        $reverso = $this->render('<x-zygma-card.back bank="BBVA" issuer="bbva.mx" />');

        preg_match('/role="img"\s+aria-label="([^"]*)"/', $frente, $f);
        preg_match('/role="img"\s+aria-label="([^"]*)"/', $reverso, $r);

        foreach (['BBVA', 'Visa', '4821', 'Ana Torres', '12/28'] as $dato) {
            $this->assertStringContainsString($dato, $f[1] ?? '');
        }
        $this->assertStringContainsString('bbva.mx', $r[1] ?? '');
    }

    /**
     * Sin nada que decir no hay imagen: un `role="img"` sin nombre es un
     * hueco que el lector anuncia vacío.
     */
    public function test_sin_datos_no_hay_imagen_sin_nombre(): void
    {
        foreach (['<x-zygma-card bank="" last4="" />', '<x-zygma-card.back />'] as $blade) {
            $html = $this->render($blade);

            $this->assertStringNotContainsString('role="img"', $html, $blade);
            $this->assertDoesNotMatchRegularExpression('/aria-label="[\s·]*"/u', $html, $blade);
        }
    }

    /**
     * El id de los degradados del chip sale de los datos: la misma tarjeta da
     * el mismo HTML en cada render, que es lo que Livewire compara.
     */
    public function test_el_id_del_chip_es_estable_y_distinto_por_tarjeta(): void
    {
        $id = fn (string $html): string => preg_match('/id="(zygma-chip-[a-z0-9]+)-edge"/', $html, $m) ? $m[1] : '';

        $una = $id($this->render('<x-zygma-card bank="BBVA" last4="4821" />'));

        $this->assertNotSame('', $una);
        $this->assertSame($una, $id($this->render('<x-zygma-card bank="BBVA" last4="4821" />')));
        $this->assertNotSame($una, $id($this->render('<x-zygma-card bank="BBVA" last4="1234" />')));
    }

    /**
     * La luminancia solo se lee de un hex. Con `var()`, `oklch()` o un nombre
     * el texto va claro sin medir nada, y sin el aviso de PHP por convertir
     * letras que no son hex; para un fondo claro está `tone="dark"`.
     */
    public function test_un_color_que_no_es_hex_no_se_mide(): void
    {
        $avisos = [];
        set_error_handler(function (int $nivel, string $mensaje) use (&$avisos): bool {
            $avisos[] = $mensaje;

            return true;
        });

        try {
            $claros = array_map(Color::wantsLightText(...), ['var(--ui-primary-500)', 'oklch(0.95 0.05 100)', 'white']);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([true, true, true], $claros);
        $this->assertSame([], $avisos);
        $this->assertFalse(Color::wantsLightText('#fff'));
        $this->assertFalse(Color::wantsLightText('#ffffff80'));
    }
}
