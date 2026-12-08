<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Rules\Telefono;
use Zygma\Ui\Support\Paises;
use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;

/**
 * `<x-zygma-number>`, `<x-zygma-phone>` y `<x-zygma-country>`: los campos ya
 * decididos sobre el campo de texto y el desplegable.
 *
 * Lo que se rompe sin verse: que el `wire:model` se quede en el control,
 * que guardaría el texto con comas o espacios en vez del número; que una
 * clase de número pierda lo suyo —el «%», el teclado de dígitos—; y que la
 * lista de países deje de ser la de ISO.
 */
class CamposConFormatoTest extends TestCase
{
    private function marcado(string $blade): string
    {
        return (string) preg_replace('/<(style|script)[^>]*>.*?<\/\1>/s', '', Blade::render($blade));
    }

    /** El enlace va al elemento de Alpine que tiene el valor, y no al control. */
    private function assertEnlazaAlMotor(string $html, string $motor, string $dato): void
    {
        $this->assertMatchesRegularExpression('/<div(?=[^>]*wire:model="'.$dato.'")(?=[^>]*x-data="'.$motor.'\()[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*wire:model/', $html);
    }

    public function test_cada_clase_de_numero_trae_lo_suyo(): void
    {
        $entero = $this->marcado('<x-zygma-number label="Pagos" wire:model="pagos" min="1" />');
        $this->assertEnlazaAlMotor($entero, 'zygmaNumber', 'pagos');
        $this->assertStringContainsString('inputmode="numeric"', $entero);
        $this->assertStringContainsString('\u0022decimales\u0022:0,\u0022min\u0022:1,', $entero);

        $decimal = $this->marcado('<x-zygma-number kind="decimal" decimals="4" label="Tipo de cambio" wire:model="tipo" />');
        $this->assertStringContainsString('inputmode="decimal"', $decimal);
        $this->assertStringContainsString('\u0022decimales\u0022:4,', $decimal);

        $porcentaje = $this->marcado('<x-zygma-number kind="percent" label="Tasa" wire:model="tasa" />');
        $this->assertStringContainsString('\u0022decimales\u0022:2,', $porcentaje);
        $this->assertMatchesRegularExpression('/<span class="zygma-campo-afijo">%<\/span>/', $porcentaje);
    }

    /**
     * El contador: los botones de paso ocupan el lugar de los afijos, y las
     * flechas del teclado hacen lo mismo. Sin `stepper`, no hay botones.
     */
    public function test_el_entero_con_stepper_trae_sus_botones_de_paso(): void
    {
        $html = $this->marcado('<x-zygma-number stepper min="1" max="48" label="Pagos" wire:model="pagos" />');

        $this->assertSame(2, substr_count($html, 'zygma-campo-afijo zygma-campo-paso'));
        $this->assertStringContainsString('x-on:click="paso(-1)"', $html);
        $this->assertStringContainsString('x-on:click="paso(1)"', $html);
        $this->assertStringContainsString('aria-label="'.__('zygma-ui::input.increase').'"', $html);
        $this->assertStringContainsString('x-on:keydown.up.prevent="paso(1)"', $html);

        $this->assertStringNotContainsString('zygma-campo-paso', $this->marcado('<x-zygma-number label="Pagos" wire:model="pagos" />'));
    }

    /**
     * La lada sale de la lista: México por defecto, o la que se pida si está;
     * con `countries`, esas y en ese orden, de cualquier país. El ejemplo de
     * libphonenumber hace de `placeholder`, y la bandera es la del paquete.
     */
    public function test_el_telefono_ofrece_sus_ladas_con_la_mascara_de_su_pais(): void
    {
        $html = $this->marcado('<x-zygma-phone label="Teléfono" wire:model="telefono" />');
        $this->assertEnlazaAlMotor($html, 'zygmaPhone', 'telefono');
        $this->assertSame(count(Paises::LADAS), substr_count($html, '\u0022mascaras\u0022'));
        $this->assertStringContainsString('\u0022pais\u0022:\u0022MX\u0022', $html);
        // La lada abre el panel de x-zygma-select, no la lista del navegador.
        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringContainsString('aria-haspopup="listbox"', $html);
        $this->assertStringContainsString('zygma-select-panel', $html);
        $this->assertStringContainsString('placeholder="'.Paises::telefonos(['MX'])['MX']['ejemplo'].'"', $html);
        $this->assertStringContainsString('type="tel"', $html);
        $this->assertStringContainsString('src="'.Paises::bandera('MX').'"', $html);

        $dos = $this->marcado('<x-zygma-phone wire:model="telefono" :countries="[\'CO\', \'ES\']" />');
        $this->assertSame(1, substr_count($dos, '\u0022CO\u0022:{'));
        $this->assertLessThan(strpos($dos, '\u0022ES\u0022:{'), strpos($dos, '\u0022CO\u0022:{'), 'en el orden en que se piden');
        $this->assertStringContainsString('\u0022pais\u0022:\u0022CO\u0022', $dos, 'México no está: manda la primera');

        $this->assertStringContainsString('placeholder="Otro"', $this->marcado('<x-zygma-phone wire:model="t" placeholder="Otro" />'));
    }

    /**
     * Las máscaras salen de los ejemplos de libphonenumber, de la más corta a
     * la más larga: un fijo de Brasil tiene 10 dígitos y un celular 11, y un
     * celular de Argentina lleva su 9. Un país sin lada se queda fuera.
     */
    public function test_cada_pais_trae_las_mascaras_de_su_fijo_y_su_celular(): void
    {
        $ladas = Paises::telefonos(['AR', 'BR', 'PE', 'AQ']);

        $this->assertSame(['AR', 'BR', 'PE'], array_keys($ladas));
        $this->assertSame('54', $ladas['AR']['codigo']);
        $this->assertSame(['## ####-####', '# ## ####-####'], $ladas['AR']['mascaras']);
        $this->assertSame([10, 11], array_map(fn (string $m): int => substr_count($m, '#'), $ladas['BR']['mascaras']));
        $this->assertSame([8, 9], array_map(fn (string $m): int => substr_count($m, '#'), $ladas['PE']['mascaras']));
    }

    /**
     * La regla valida contra libphonenumber, no contra una longitud: «+52123»
     * tiene el formato pero no es un número. Con países, solo esos; con
     * `celular`, nada de fijos.
     */
    public function test_la_regla_valida_el_telefono_de_verdad(): void
    {
        $pasa = fn (mixed $valor, Telefono $regla): bool => Validator::make(['t' => $valor], ['t' => [$regla]])->passes();

        $this->assertTrue($pasa('+525512345678', new Telefono));
        $this->assertFalse($pasa('+52123', new Telefono));
        $this->assertFalse($pasa('hola', new Telefono));

        $this->assertTrue($pasa('+525512345678', new Telefono(['mx', 'US'])));
        $this->assertFalse($pasa('+573001234567', new Telefono(['MX', 'US'])));

        $this->assertTrue($pasa('+573001234567', new Telefono(celular: true)));
        $this->assertFalse($pasa('+576012345678', new Telefono(celular: true)), 'un fijo de Bogotá no es un celular');

        $mensaje = Validator::make(['telefono' => '+52123'], ['telefono' => [new Telefono]])->errors()->first('telefono');
        $this->assertStringContainsString('telefono', $mensaje);
    }

    /** Las banderas las sirve el paquete, con caché larga y sin sesión. */
    public function test_la_ruta_sirve_las_banderas(): void
    {
        $respuesta = $this->get(Paises::bandera('MX'));
        $respuesta->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('immutable', (string) $respuesta->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $respuesta->headers->get('X-Content-Type-Options'));

        $this->get('/zygma-ui/flags/zz.svg')->assertNotFound();
        $this->get('/zygma-ui/flags/MX.svg')->assertNotFound();

        foreach (Paises::codigos() as $codigo) {
            $this->assertFileExists(__DIR__.'/../../resources/flags/'.strtolower($codigo).'.svg', "falta la bandera de $codigo");
        }
    }

    public function test_la_lista_de_paises_es_la_de_iso_con_latinoamerica_primero(): void
    {
        $codigos = Paises::codigos();
        $this->assertCount(249, $codigos);
        $this->assertSame($codigos, array_values(array_unique($codigos)));
        $this->assertSame([], array_diff(Paises::LATINOAMERICA, $codigos));
        $this->assertSame([], array_diff(Paises::LADAS, $codigos));

        $grupos = Paises::opciones(null, 'es');
        $this->assertSame(__('zygma-ui::country.latin_america'), $grupos[0]['label']);
        $this->assertCount(count(Paises::LATINOAMERICA), $grupos[0]['options']);
        $this->assertCount(249 - count(Paises::LATINOAMERICA), $grupos[1]['options']);
        $this->assertSame(Paises::bandera('AR'), $grupos[0]['options'][0]['image']);
        // En el orden del idioma: Argentina primero y México antes que Nicaragua.
        $codigosDelGrupo = array_map(fn (array $o): string => $o['value'], $grupos[0]['options']);
        $this->assertLessThan(array_search('NI', $codigosDelGrupo, true), array_search('MX', $codigosDelGrupo, true));
        $this->assertSame('AR', $codigosDelGrupo[0]);

        $html = $this->marcado('<x-zygma-country label="País" wire:model="pais" :countries="[\'MX\', \'CO\']" />');
        $this->assertStringContainsString('wire:model="pais"', $html);
        $this->assertStringNotContainsString('Argentina', $html);
        // Cerrado dice «México» y no «Latinoamérica › México»: el grupo solo ordena.
        $this->assertStringContainsString('groupInLabel: false', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }
}
