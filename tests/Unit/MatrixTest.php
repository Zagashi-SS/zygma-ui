<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * `<x-zygma-matrix>` se comprueba por lo que pone en el canvas y por lo que el
 * JS que inyecta promete.
 *
 * Los tres últimos casos miran el código del script, que es raro en una prueba
 * y aquí es lo único que sirve: los tres arreglos que traen este componente
 * son invisibles en el HTML y se pierden con un descuido, y lo que dejan al
 * perderse es una trama congelada que nadie echa en falta —no sabes que
 * debería moverse—.
 */
class MatrixTest extends TestCase
{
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

    private function js(): string
    {
        return (string) app('zygma-ui.matrix');
    }

    public function test_pinta_un_canvas_con_su_silueta_y_sus_ajustes(): void
    {
        $html = $this->render('<x-zygma-matrix silhouette="/img/clave.svg" step="18" scale="0.92" fade="0.3" />');

        // Y el paso por defecto: 9, que es donde la silueta se lee sobre papel
        // claro. Con 13 —lo que venía de la aplicación— se adivinaba.
        $this->assertStringContainsString('data-paso="9"', $this->render('<x-zygma-matrix />'));

        $this->assertStringContainsString('data-zygma-matrix', $html);
        $this->assertStringContainsString('data-silueta="/img/clave.svg"', $html);
        $this->assertStringContainsString('data-paso="18"', $html);
        $this->assertStringContainsString('data-escala="0.92"', $html);
        $this->assertStringContainsString('data-cede="0.3"', $html);
    }

    /** Sin silueta sigue siendo fondo de marca: una malla lisa. */
    public function test_sin_silueta_no_declara_ninguna(): void
    {
        $html = $this->render('<x-zygma-matrix />');

        $this->assertStringContainsString('data-zygma-matrix', $html);
        $this->assertStringNotContainsString('data-silueta', $html);
    }

    public function test_queda_fuera_del_arbol_de_accesibilidad(): void
    {
        // Es fondo: un lector de pantalla no tiene nada que anunciar aquí.
        $this->assertStringContainsString('aria-hidden="true"', $this->render('<x-zygma-matrix />'));
    }

    /**
     * Pedir la silueta con CORS a un servidor que no lo contesta contamina el
     * lienzo, y entonces `getImageData` lanza. Es lo que dejaba la trama
     * quieta en la versión de la que viene este componente.
     */
    public function test_no_pide_la_silueta_con_cors(): void
    {
        $this->assertStringNotContainsString('crossOrigin', $this->js());
    }

    /**
     * La preferencia de movimiento se escucha mientras la página vive. Leerla
     * una vez deja sin animación, hasta recargar, a quien la quite.
     */
    public function test_escucha_los_cambios_de_movimiento_reducido(): void
    {
        $js = $this->js();

        $this->assertStringContainsString('prefers-reduced-motion', $js);
        $this->assertStringContainsString("addEventListener('change'", $js);
        $this->assertStringNotContainsString('const quieto', $js, 'la preferencia volvió a leerse una sola vez');
    }

    /**
     * Sobre papel claro los puntos van en el neutro oscuro y no en el naranja.
     *
     * A la opacidad que pide un fondo, el naranja se lava contra el papel y la
     * silueta deja de leerse: lo que queda es una textura sin dibujo. El
     * acento vuelve con la onda, que es cuando hay algo que señalar.
     */
    public function test_en_claro_los_puntos_no_van_en_naranja(): void
    {
        $html = $this->render('<x-zygma-matrix silhouette="/a.svg" />');

        $this->assertStringContainsString('data-color-claro="#1C1B1A"', $html);
        $this->assertStringContainsString('data-color-cresta="#E85002"', $html);
        $this->assertStringContainsString('data-color="#E85002"', $html);

        // Y el punto vira hacia el tono de la cresta conforme la luz lo alcanza.
        $this->assertStringContainsString('cfg.brillo[i]', $this->js());
    }

    /**
     * El modo de onda lo decide la silueta: una forma compacta se enciende
     * entera con el anillo; una hecha de trozos separados —barras, dígitos—
     * solo se lee si se encienden en orden, que es lo que hace el barrido.
     */
    public function test_la_onda_tiene_dos_formas_de_recorrer_la_silueta(): void
    {
        $this->assertStringContainsString(
            'data-modo="barrido"',
            $this->render('<x-zygma-matrix wave="barrido" />')
        );

        // Lo que no se reconoce cae al anillo, que es el que vale para
        // cualquier silueta.
        $this->assertStringContainsString(
            'data-modo="anillo"',
            $this->render('<x-zygma-matrix />')
        );

        $js = $this->js();
        $this->assertStringContainsString("dataset.modo === 'barrido'", $js);
        $this->assertStringContainsString('Math.abs(p.x - avance)', $js, 'el barrido dejó de recorrer el eje X');
    }

    /**
     * Una onda pedida desde fuera del lienzo entra por su borde.
     *
     * Medir desde donde se pulsó de verdad parece lo correcto y no lo es: con
     * el formulario ocupando dos tercios, el clic nace a seiscientos píxeles
     * de la trama, la cresta tarda casi un segundo en asomar y para entonces
     * su fuerza ya decayó. Lo que se ve entonces es nada.
     */
    public function test_la_onda_que_nace_fuera_entra_por_el_borde(): void
    {
        $js = $this->js();

        $this->assertMatchesRegularExpression(
            '/x:\s*Math\.min\(Math\.max\(x, 0\), rect\.width\)/',
            $js,
            'la onda volvió a nacer en las coordenadas crudas del toque'
        );
        $this->assertMatchesRegularExpression('/y:\s*Math\.min\(Math\.max\(y, 0\), rect\.height\)/', $js);
    }

    /**
     * Y el bucle arranca antes de tocar la silueta: si el arranque vuelve a
     * vivir dentro del `onload`, una lectura que lance se lo lleva por delante
     * y la trama no se mueve nunca.
     */
    public function test_el_bucle_arranca_aunque_la_silueta_falle(): void
    {
        $js = $this->js();

        $arranque = strpos($js, 'arrancarBucle();');
        $onload = strpos($js, 'silueta.onload');

        $this->assertNotFalse($arranque);
        $this->assertNotFalse($onload);
        $this->assertLessThan(
            $onload,
            $arranque,
            'el bucle volvió a arrancar dentro del onload de la silueta'
        );

        $this->assertStringContainsString('catch (e)', $js, 'la lectura del lienzo dejó de estar aislada');
    }
}
