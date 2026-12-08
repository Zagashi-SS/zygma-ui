<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;

/**
 * Lo que la revisión de Display halló en las piezas de datos y estado
 * (DUI-67): la insignia, el avatar, el panel, el stat y el azulejo. Ninguno
 * cambia su API; son los casos en que una entrada corriente las rompía.
 */
class PiezasDePresentacionTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<style\b[^>]*>.*?<\/style>/s', '', Blade::render($blade, $data));
    }

    /**
     * El icono de una insignia sale de la base, uno por fila: un nombre viejo
     * o vacío tumbaba la página entera. Cae al punto, como sin `svg()`.
     */
    public function test_un_icono_que_no_existe_cae_al_punto(): void
    {
        require_once __DIR__.'/Support/svg.php';

        foreach (['lucide-no-existe', ''] as $icono) {
            $html = $this->render('<x-zygma-badge tone="success" :icon="$i">Activo</x-zygma-badge>', ['i' => $icono]);
            $this->assertStringContainsString('rounded-full bg-current', $html, "icono «{$icono}»");
        }
    }

    /**
     * En `forced-colors` el navegador quita los fondos: la excepcional, que se
     * marca con el suyo, quedaba en texto pelado y se veía menos que la normal.
     * Un borde transparente se vuelve visible ahí y no se ve en lo demás.
     */
    public function test_la_excepcional_conserva_su_contorno_en_forced_colors(): void
    {
        $this->assertStringContainsString('border border-transparent bg-danger/10 text-danger', $this->render('<x-zygma-badge tone="danger" strong>Vencida</x-zygma-badge>'));
    }

    /** El texto va en su caja: con `truncate` en la pastilla, la elipsis no salía. */
    public function test_el_texto_de_la_insignia_se_recorta_con_elipsis(): void
    {
        $this->assertStringContainsString('<span class="min-w-0 truncate">Activo</span>', $this->render('<x-zygma-badge>Activo</x-zygma-badge>'));
    }

    /** `image=""` es sin imagen: salía la inicial sin fondo, una letra suelta. */
    public function test_una_imagen_vacia_cuenta_como_sin_imagen(): void
    {
        $html = $this->render('<x-zygma-avatar label="Ana" image="" />');

        $this->assertStringContainsString('zygma-avatar-marca', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    /** Un avatar por fila: los de abajo esperan a que se vean. */
    public function test_el_retrato_carga_diferido(): void
    {
        $this->assertStringContainsString('<img src="/ana.jpg" alt="" loading="lazy" decoding="async">', $this->render('<x-zygma-avatar label="Ana" image="/ana.jpg" />'));
    }

    /**
     * El texto sobre un color que no controla contrasta solo: blanco fijo
     * sobre un amarillo de marca daba 1.46:1. El blanco queda de respaldo.
     */
    public function test_la_inicial_contrasta_con_su_fondo(): void
    {
        $this->assertStringContainsString('style="background-color: #FFD100; color: #fff; color: contrast-color(#FFD100)"', $this->render('<x-zygma-avatar label="Ana" color="#FFD100" />'));
        $this->assertStringContainsString('color: contrast-color(var(--ui-primary-500, #c44000));', (string) app('zygma-ui.avatar-styles'));
    }

    /** La inicial es la primera letra que se ve, no el primer punto de código. */
    public function test_la_inicial_no_parte_banderas_ni_acentos(): void
    {
        $this->assertStringContainsString("\u{1F1F2}\u{1F1FD}", $this->render('<x-zygma-avatar :label="$l" />', ['l' => "\u{1F1F2}\u{1F1FD} México"]));
        $this->assertStringContainsString("E\u{0301}", $this->render('<x-zygma-avatar :label="$l" />', ['l' => "e\u{0301}mile"]));
    }

    /** El nivel del título lo decide quien lo pone: bajo un `<h1>`, un `<h3>` se saltaba uno. */
    public function test_el_titulo_del_panel_toma_su_nivel(): void
    {
        $this->assertStringContainsString('<h3 class="text-sm font-semibold text-content">Saldo</h3>', $this->render('<x-zygma-panel title="Saldo" />'));
        $this->assertStringContainsString('<h2 class="text-sm font-semibold text-content">Saldo</h2>', $this->render('<x-zygma-panel title="Saldo" :level="2" />'));
    }

    /** Sin variables que escribir, ni el azulejo ni el panel dejan un `style=""`. */
    public function test_sin_variables_no_hay_style_vacio(): void
    {
        $this->assertStringNotContainsString('style=""', $this->render('<x-zygma-tile tone="info" />'));
        $this->assertStringNotContainsString('style=""', $this->render('<x-zygma-panel title="Saldo" />'));
    }

    /** El valor admite un bloque: dentro de un `<p>`, un `<div>` del slot lo cerraba antes de tiempo. */
    public function test_el_valor_del_stat_admite_un_bloque(): void
    {
        $this->assertMatchesRegularExpression('/<div class="zygma-stat-valor[^"]*">\s*<div>\$8,320<\/div>\s*<\/div>/', $this->render('<x-zygma-stat label="Saldo"><div>$8,320</div></x-zygma-stat>'));
    }

    /**
     * La hoja del azulejo va en `@layer components`: sin capa ganaba a las
     * utilidades del consumidor, y `class="hidden"` no lo escondía. Las
     * `@property` van fuera, y quien lee su variable trae su valor de partida.
     */
    public function test_la_hoja_del_azulejo_cede_a_las_utilidades(): void
    {
        $hoja = (string) app('zygma-ui.tile-styles');
        $fueraDeCapa = $this->fueraDeLasCapas((string) preg_replace('/\/\*.*?\*\//s', '', $hoja));

        $this->assertStringNotContainsString('.zygma-tile', $fueraDeCapa, 'una regla del azulejo quedó fuera de la capa');
        $this->assertStringContainsString('@property --zygma-tile-giro', $fueraDeCapa);
        $this->assertStringContainsString('var(--zygma-tile-giro, 0deg)', $hoja);
        $this->assertStringContainsString('var(--zygma-tile-g1, 108%)', $hoja);
    }

    /** La hoja sin sus bloques `@layer components { … }`, contando llaves. */
    private function fueraDeLasCapas(string $hoja): string
    {
        $fuera = '';
        $i = 0;
        while (($inicio = strpos($hoja, '@layer components', $i)) !== false) {
            $fuera .= substr($hoja, $i, $inicio - $i);
            $j = strpos($hoja, '{', $inicio);
            for ($nivel = 1, $j++; $nivel > 0; $j++) {
                $nivel += match ($hoja[$j]) {
                    '{' => 1, '}' => -1, default => 0
                };
            }
            $i = $j;
        }

        return $fuera.substr($hoja, $i);
    }

    /** El brillo del panel usa color relativo, que aún no es Baseline amplio: sin él, un respaldo. */
    public function test_el_brillo_del_panel_tiene_respaldo_sin_color_relativo(): void
    {
        $hoja = (string) app('zygma-ui.panel-styles');

        $this->assertStringContainsString('@supports (color: oklch(from red l c h))', $hoja);
        $this->assertMatchesRegularExpression('/--zygma-panel-m1: color-mix\(in oklab, var\(--zygma-panel-tinta\) \d+%, transparent\);/', $hoja);
    }
}
