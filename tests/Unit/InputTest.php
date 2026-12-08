<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * `<x-zygma-input>` tiene cuatro cosas que fallan sin que nada reviente: de
 * dónde saca el nombre del campo para pintar el error, si el rótulo queda
 * atado al control, a qué elemento va cada atributo, y si un campo con afijo
 * mide lo mismo que uno sin él.
 */
class InputTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return (string) preg_replace('/<style>.*?<\/style>/s', '', Blade::render($blade, $data));
    }

    /**
     * `$errors` no se pasa como dato: un componente anónimo no ve el ámbito
     * de la vista que lo monta. En producción lo comparte un middleware del
     * grupo `web` con `View::share`, y eso es lo que se imita aquí.
     */
    private function conError(string $campo, string $blade): string
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag([$campo => ['Este campo es obligatorio.']]));

        View::share('errors', $bolsa);

        try {
            return $this->render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }
    }

    /**
     * El rótulo apunta al campo. Si el `for` y el `id` se separan, un lector
     * de pantalla anuncia un control sin nombre y nada falla a la vista.
     */
    public function test_el_rotulo_queda_atado_al_campo(): void
    {
        $html = $this->render('<x-zygma-input label="Titular" />');

        $this->assertSame(1, preg_match('/<label for="([^"]+)"/', $html, $m));
        $this->assertStringContainsString('id="'.$m[1].'"', $html);
    }

    public function test_dos_campos_no_comparten_identificador(): void
    {
        $html = $this->render('<x-zygma-input label="A" /><x-zygma-input label="B" />');

        preg_match_all('/<label for="([^"]+)"/', $html, $ids);
        $this->assertCount(2, array_unique($ids[1]));
    }

    /**
     * El nombre del campo sale de cualquier `wire:model`, encadene los
     * modificadores que encadene. La versión que busca tres variantes sueltas
     * deja fuera `wire:model.live.debounce.400ms`, que es real y frecuente.
     *
     * @return array<string, array{string}>
     */
    public static function modelos(): array
    {
        return [
            'a secas' => ['wire:model'],
            'en vivo' => ['wire:model.live'],
            'al salir' => ['wire:model.blur'],
            'en vivo y al salir' => ['wire:model.live.blur'],
            'en vivo con espera' => ['wire:model.live.debounce.400ms'],
        ];
    }

    #[DataProvider('modelos')]
    public function test_el_error_se_pinta_venga_como_venga_el_modelo(string $modificador): void
    {
        $html = $this->conError('form.alias', '<x-zygma-input label="Alias" '.$modificador.'="form.alias" />');

        $this->assertStringContainsString('Este campo es obligatorio.', $html, "no pintó el error con $modificador");
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('zygma-campo-invalid', $html);
    }

    /**
     * Un campo sin `wire:model` no se cuelga el error de otro.
     *
     * `MessageBag::has(null)` devuelve si hay algún error, no si lo hay para
     * un campo sin nombre, así que un `@error` sin guarda pinta el primer
     * mensaje del formulario bajo un campo que no lo pidió.
     */
    public function test_un_campo_sin_modelo_no_se_cuelga_el_error_de_otro(): void
    {
        $html = $this->conError('form.alias', '<x-zygma-input label="Folio" value="MX-00421" disabled />');

        $this->assertStringNotContainsString('Este campo es obligatorio.', $html);
        $this->assertStringNotContainsString('aria-invalid', $html);
    }

    public function test_sin_error_no_hay_aviso(): void
    {
        $html = $this->render('<x-zygma-input label="Alias" wire:model="form.alias" />');

        $this->assertStringNotContainsString('aria-invalid', $html);
        $this->assertStringNotContainsString('zygma-campo-invalid', $html);
    }

    /**
     * Los atributos nativos viajan en la bolsa y llegan al control, no al
     * bloque: un `placeholder` en el `<div>` de fuera no hace nada.
     */
    public function test_los_atributos_nativos_llegan_al_control(): void
    {
        $html = $this->render('<x-zygma-input label="Monto" type="number" min="0" step="0.01" maxlength="8" placeholder="0.00" wire:model="form.monto" />');

        $this->assertMatchesRegularExpression('/<input[^>]*type="number"/', $html);
        foreach (['min="0"', 'step="0.01"', 'maxlength="8"', 'placeholder="0.00"', 'wire:model="form.monto"'] as $a) {
            $this->assertMatchesRegularExpression('/<input[^>]*'.preg_quote($a, '/').'/', $html, "falta $a en el control");
        }
    }

    /**
     * La contraseña trae su botón de ver (DUI-80): un `<button type="button">`
     * para que no envíe el formulario, con rótulo fijo y `aria-pressed`, y el
     * campo cambia de tipo desde Alpine. El aviso de Bloq Mayús es una región
     * viva que ya está en la página, vacía.
     */
    public function test_la_contrasena_trae_su_boton_de_ver_y_el_aviso_de_mayusculas(): void
    {
        $html = $this->render('<x-zygma-input label="Contraseña" type="password" wire:model="clave" autocomplete="new-password" />');

        $this->assertMatchesRegularExpression('/<input type="password" x-bind:type="ver \? \'text\' : \'password\'"[^>]*autocomplete="new-password"/', $html);
        $this->assertMatchesRegularExpression('/<button type="button" x-on:click="ver = ! ver"[^>]*aria-pressed="false"[^>]*aria-label="'.preg_quote(__('zygma-ui::input.show_password'), '/').'"/', $html);
        $this->assertMatchesRegularExpression('/<p role="status"[^>]*x-text="mayus \?/', $html);
        $this->assertStringContainsString('x-data="{ ver: false, mayus: false }"', $html);
        $this->assertMatchesRegularExpression('/<input type="password"[^>]*class="[^"]*\bpe-9\b/', $html);
    }

    /** Fuera de la contraseña, y en la caja de un afijo, no hay botón. */
    public function test_sin_contrasena_o_con_afijo_no_hay_boton_de_ver(): void
    {
        foreach (['<x-zygma-input label="Alias" />', '<x-zygma-input label="PIN" type="password" prefix="#" />'] as $blade) {
            $html = $this->render($blade);

            $this->assertStringNotContainsString('aria-pressed', $html, $blade);
            $this->assertStringNotContainsString('role="status"', $html, $blade);
        }
    }

    /** Deshabilitada, el botón tampoco se pulsa: el campo no cuenta. */
    public function test_la_contrasena_deshabilitada_apaga_su_boton(): void
    {
        $this->assertMatchesRegularExpression('/<button type="button"[^>]*aria-pressed="false"[^>]*disabled/', $this->render('<x-zygma-input type="password" disabled />'));
    }

    /**
     * Con error, el aviso se corre a la izquierda del botón (la clase
     * `zygma-campo-clave`) y el campo deja aire para los dos.
     */
    public function test_la_contrasena_con_error_deja_aire_para_el_aviso_y_el_boton(): void
    {
        $html = $this->conError('clave', '<x-zygma-input type="password" wire:model="clave" />');

        $this->assertMatchesRegularExpression('/<div class="[^"]*zygma-campo-invalid[^"]*zygma-campo-clave/', $html);
        $this->assertMatchesRegularExpression('/<input type="password"[^>]*class="[^"]*\bpe-16\b/', $html);
    }

    /** La clase que pone quien lo usa es del bloque, que es lo que se coloca. */
    public function test_la_clase_va_al_bloque_y_no_al_control(): void
    {
        $html = $this->render('<x-zygma-input label="A" class="md:col-span-2" />');

        $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*md:col-span-2/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*md:col-span-2/', $html);
    }

    /**
     * La cursiva y el candado cuelgan de `:read-only` en el control, así que
     * `readonly` tiene que llegar a él. Con `:readonly="false"`, como el slug
     * de un registro nuevo, no llega nada y el campo se edita.
     */
    public function test_solo_lectura_llega_al_control_y_false_no(): void
    {
        $this->assertMatchesRegularExpression('/<input[^>]*readonly/', $this->render('<x-zygma-input wire:model="slug" readonly />'));
        $this->assertMatchesRegularExpression('/<textarea[^>]*readonly/', $this->render('<x-zygma-input wire:model="nota" rows="3" readonly />'));
        $this->assertStringNotContainsString('readonly', $this->render('<x-zygma-input wire:model="slug" :readonly="false" />'));
    }

    public function test_con_filas_es_un_area_de_texto(): void
    {
        $html = $this->render('<x-zygma-input label="Notas" rows="4" wire:model="form.notas" />');

        $this->assertStringContainsString('<textarea', $html);
        $this->assertStringContainsString('rows="4"', $html);
        $this->assertStringNotContainsString('<input', $html);
    }

    /**
     * Un campo con afijo mide lo mismo que uno sin él. El marco pasa a la
     * caja, así que al control hay que descontarle sus dos píxeles de borde;
     * sin eso, dos campos hermanos quedan desalineados.
     */
    public function test_el_afijo_no_cambia_el_alto_del_campo(): void
    {
        $solo = $this->render('<x-zygma-input label="A" />');
        $conAfijo = $this->render('<x-zygma-input label="A" prefix="$" />');

        $this->assertMatchesRegularExpression('/<input[^>]*\bh-9\b/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*h-\[34px\]/', $conAfijo);
        $this->assertStringContainsString('zygma-campo-caja', $conAfijo);
        $this->assertStringContainsString('<span class="zygma-campo-afijo">$</span>', $conAfijo);
    }

    public function test_el_sufijo_va_detras_del_control(): void
    {
        $html = $this->render('<x-zygma-input label="Tasa" suffix="%" />');

        $this->assertSame(1, preg_match('/<input.*?<span class="zygma-campo-afijo">%<\/span>/s', $html));
    }

    public function test_lo_obligatorio_se_anuncia_ademas_del_asterisco(): void
    {
        $html = $this->render('<x-zygma-input label="Alias" required />');

        // El asterisco es decorativo; quien informa es el rótulo de al lado,
        // que además se traduce.
        $this->assertStringContainsString('aria-hidden="true">*</span>', $html);
        $this->assertStringContainsString('sr-only">(required)', $html);

        $this->app->setLocale('es');
        $this->assertStringContainsString('sr-only">(obligatorio)', $this->render('<x-zygma-input label="Alias" required />'));
    }

    public function test_la_pista_sale_debajo(): void
    {
        $html = $this->render('<x-zygma-input label="Alias" hint="Como lo llamas tú." />');

        $this->assertStringContainsString('Como lo llamas tú.', $html);
    }

    /**
     * En modo dinero el `wire:model` va al elemento de Alpine y NO al control.
     *
     * Si se cuela en el control, Livewire guarda el texto que se ve —«1,250.50»,
     * con su coma— en una columna de enteros. La columna es `integer`, así que
     * el valor llega truncado o en cero y nadie ve un error.
     */
    public function test_en_dinero_el_modelo_va_al_elemento_de_alpine(): void
    {
        $html = $this->render('<x-zygma-input label="Monto" money prefix="$" wire:model="form.amount_cents" />');

        $this->assertMatchesRegularExpression('/<div[^>]*x-modelable="centavos"[^>]*wire:model="form\.amount_cents"|<div[^>]*wire:model="form\.amount_cents"[^>]*x-modelable="centavos"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*wire:model/', $html);
        $this->assertStringContainsString('zygmaMoney({ decimales: 2 })', $html);
    }

    /** Los decimales de la moneda llegan al JS, no se dan por supuestos. */
    public function test_los_decimales_son_del_consumidor(): void
    {
        $this->assertStringContainsString('zygmaMoney({ decimales: 0 })', $this->render('<x-zygma-input label="Yenes" money :decimals="0" />'));
    }

    /**
     * El control de dinero es de texto. Un `type="number"` no admite
     * separadores de millares ni deja mover el cursor entre ellos.
     */
    public function test_el_control_de_dinero_es_de_texto(): void
    {
        $html = $this->render('<x-zygma-input label="Monto" money prefix="$" />');

        $this->assertMatchesRegularExpression('/<input[^>]*type="text"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*inputmode="decimal"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*x-model="texto"/', $html);
    }

    /** Sin un campo de dinero en la página, su JS no entra. */
    public function test_el_js_del_dinero_solo_entra_si_hace_falta(): void
    {
        $this->assertStringNotContainsString('zygmaMoney', Blade::render('<x-zygma-input label="Alias" />'));
        $this->assertStringContainsString('zygmaMoney', Blade::render('<x-zygma-input label="Monto" money />'));
    }

    public function test_el_js_del_dinero_va_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-input label="A" money /><x-zygma-input label="B" money />');

        $this->assertSame(1, substr_count($html, 'function aCentavos('));
    }

    public function test_la_hoja_va_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-input label="A" /><x-zygma-input label="B" />');

        $this->assertSame(1, substr_count($html, '.zygma-campo-caja {'));
    }

    /**
     * `sm` mide 32 px, el alto de los controles de una tabla, y con afijo
     * también: la caja pone el marco y al control se le descuentan sus dos
     * píxeles, igual que en el tamaño de siempre.
     */
    public function test_el_tamano_sm_mide_32_px_con_afijo_o_sin_el(): void
    {
        $solo = $this->render('<x-zygma-input label="A" size="sm" />');
        $conAfijo = $this->render('<x-zygma-input label="A" size="sm" prefix="$" />');

        $this->assertMatchesRegularExpression('/<input[^>]*\bh-8\b/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*\brounded-lg\b/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*h-\[30px\]/', $conAfijo);
        $this->assertStringContainsString('zygma-campo-caja-sm', $conAfijo);
        $this->assertStringNotContainsString('zygma-campo-caja-sm', $this->render('<x-zygma-input label="A" prefix="$" />'));
    }

    /**
     * `xs` mide 28 px, el de la piel densa de una tabla (DUI-15): radio de 6,
     * px-2 y texto de 13 px, como el botón `xs`. Con afijo también.
     */
    public function test_el_tamano_xs_mide_28_px_con_afijo_o_sin_el(): void
    {
        $solo = $this->render('<x-zygma-input label="A" size="xs" />');
        $conAfijo = $this->render('<x-zygma-input label="A" size="xs" suffix="%" />');

        $this->assertMatchesRegularExpression('/<input[^>]*\bh-7\b/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*\brounded-md px-2\b/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*text-\[13px\]/', $solo);
        $this->assertMatchesRegularExpression('/<input[^>]*h-\[26px\]/', $conAfijo);
        $this->assertStringContainsString('zygma-campo-caja-xs', $conAfijo);
    }

    /**
     * Con `cell` y `rows` (DUI-42), el área de texto de un formulario es el
     * editor de una celda: sale al `body` y se ancla encima del <td>, con el
     * recuadro de la activa crecido. Lo que pone la celda —`x-model`, el
     * máximo— llega al <textarea>; `title-from` se evalúa en la celda. Sin
     * rótulo ni pista: los dice la columna.
     */
    public function test_en_la_celda_el_area_sale_al_body_y_se_ancla_al_td(): void
    {
        $html = $this->render('<x-zygma-input cell rows="3" label="Notas" hint="Lo que haga falta" x-model="borrador" x-bind:maxlength="limite.max" title-from="titulo" />');

        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString(e("closest('td')"), $html);
        // Hasta el `>` que cierra la etiqueta: el `x-init` lleva un `=>` dentro.
        preg_match('/<textarea\b.*?\n\s*><\/textarea>/s', $html, $area);
        $this->assertNotEmpty($area, 'falta el área');
        $this->assertStringContainsString('x-model="borrador"', $area[0]);
        $this->assertStringContainsString('x-bind:maxlength="limite.max"', $area[0]);
        $this->assertStringContainsString('field-sizing-content', $area[0]);
        $this->assertStringContainsString(e("titulo: (titulo) || ''"), $html);
        $this->assertStringContainsString('zygma-cell-enter', $html);
        $this->assertStringContainsString('zygma-cell-save', $html);
        // Tab y la salida del foco salen desde la raíz, dentro de la celda
        // (DUI-66): Tab reenviado como Escape, y `zygma-cell-leave`.
        $this->assertStringContainsString(e("new KeyboardEvent('keydown', { key: 'Tab', shiftKey: e.shiftKey, bubbles: true, cancelable: true })"), $html);
        $this->assertStringContainsString('zygma-cell-leave', $html);
        $this->assertStringContainsString('x-on:focusout="salir($event)"', $html);
        $this->assertStringNotContainsString('<label', $html);
        $this->assertStringNotContainsString('Lo que haga falta', $html);

        // En grande, la gramática de un diálogo (DUI-43): su caja y su telón,
        // el distintivo en la cabecera y los botones de la casa en el pie. Es
        // un `<dialog>` que se abre con `showModal()` (DUI-66): lo de fuera
        // queda `inert` sin código, y el telón es su `::backdrop`.
        $this->assertStringContainsString('zygma-dialog-chrome', $html);
        $this->assertMatchesRegularExpression('/<template x-teleport="body">\s*<dialog\s+x-ref="panel"/', $html);
        $this->assertStringContainsString('showModal()', $html);
        $this->assertStringContainsString('backdrop:bg-', $html);
        $this->assertStringNotContainsString('x-ref="telon"', $html);
        $this->assertStringContainsString('zygma-tile', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*zygma-btn-primary|<button[^>]*zygma-btn-primary[^>]*type="button"/s', $html);
        $this->assertStringContainsString('x-on:click="avisar(\'zygma-cell-save\')"', $html);

        // Sin `rows`, `cell` no cambia nada: el campo de una línea es del motor.
        $this->assertStringNotContainsString('x-teleport', $this->render('<x-zygma-input cell />'));
    }

    /**
     * Un ancho que llega en `class` gana al de siempre: con `w-full` puesto,
     * un `w-56` perdía por el orden de la hoja y el buscador de una barra
     * ocupaba la fila entera. Uno con prefijo (`sm:w-56`) deja el de base.
     */
    public function test_un_ancho_en_class_gana_al_de_siempre(): void
    {
        $this->assertMatchesRegularExpression('/<div class="w-56">/', $this->render('<x-zygma-input class="w-56" />'));
        $this->assertMatchesRegularExpression('/<div class="w-full">/', $this->render('<x-zygma-input />'));
        $this->assertMatchesRegularExpression('/<div class="w-full sm:w-56">/', $this->render('<x-zygma-input class="sm:w-56" />'));
    }

    /**
     * `icon` pone un icono a la izquierda —la lupa de un buscador— y aparta el
     * texto lo que mide, en cada tamaño. Es decoración: no se lee ni toma el
     * puntero. Sin `svg()` en la aplicación, el nombre se ignora y el texto no
     * se aparta.
     */
    public function test_el_icono_va_a_la_izquierda_y_aparta_el_texto(): void
    {
        // Solo si nadie cargó antes el sustituto: una vez definida, `svg()`
        // existe para el resto de la suite.
        if (! function_exists('svg')) {
            $this->assertStringNotContainsString('ps-8', $this->render('<x-zygma-input size="sm" icon="lucide-search" />'));
        }

        require_once __DIR__.'/Support/svg.php';

        foreach (['md' => 'ps-9', 'sm' => 'ps-8', 'xs' => 'ps-7'] as $tamano => $sangria) {
            $html = $this->render('<x-zygma-input size="'.$tamano.'" icon="lucide-search" placeholder="Buscar" />');
            preg_match('/<input[^>]*>/', $html, $campo);

            $this->assertStringContainsString($sangria, $campo[0], "en $tamano");
        }

        $this->assertMatchesRegularExpression('/<span[^>]*pointer-events-none absolute[^>]*aria-hidden="true"[^>]*>\s*<svg data-icono="lucide-search"/', $html);
    }

    /**
     * El id sale del dato: uno al azar cambiaba en cada render, el morph de
     * Livewire tomaba el campo por otro y lo reemplazaba, y con `.live` se
     * perdía el foco a media escritura.
     */
    public function test_el_id_es_el_mismo_en_cada_render(): void
    {
        $this->assertStringContainsString('id="zygma-input-monto"', Blade::render('<x-zygma-input wire:model.live.debounce.400ms="monto" />'));
        $this->assertStringContainsString('id="zygma-input-monto"', Blade::render('<x-zygma-input wire:model.live.debounce.400ms="monto" />'));
    }
}
