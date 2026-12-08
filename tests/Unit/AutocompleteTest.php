<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * `<x-zygma-autocomplete>` se comprueba por lo que renderiza. Lo que puede
 * fallar sin que nada reviente es a qué elemento va cada atributo: el enlace
 * tiene que ir al de Alpine y no al campo, o `strict` deja de filtrar.
 */
class AutocompleteTest extends TestCase
{
    private function render(string $blade): string
    {
        return (string) preg_replace('/<(style|script)>.*?<\/\1>/s', '', Blade::render($blade));
    }

    public function test_declara_el_combobox_de_texto_y_su_lista(): void
    {
        $html = $this->render('<x-zygma-autocomplete label="Beneficiario" id="ben" />');

        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('aria-autocomplete="list"', $html);
        $this->assertStringContainsString('aria-controls="ben-list"', $html);
        $this->assertStringContainsString('id="ben-list"', $html);
        $this->assertStringContainsString('for="ben"', $html);
    }

    /**
     * Con el `wire:model` en el `<input>`, Livewire leería lo tecleado y se
     * saltaría a Alpine: el estricto guardaría texto que no está en la lista.
     * El resto de los atributos sí son del campo.
     */
    public function test_el_enlace_va_al_elemento_modelable_y_lo_demas_al_campo(): void
    {
        $html = $this->render('<x-zygma-autocomplete wire:model.live.debounce.400ms="nombre" name="nombre" maxlength="80" />');

        $this->assertMatchesRegularExpression('/x-modelable="model"\s+wire:model\.live\.debounce\.400ms="nombre"/', $html);
        $this->assertSame(1, substr_count($html, 'wire:model'));

        // Hasta el panel y no hasta el primer `>`: el campo lleva `active >= 0`.
        preg_match('/<input.*?<template x-teleport/s', $html, $campo);
        $this->assertStringContainsString('name="nombre"', $campo[0]);
        $this->assertStringContainsString('maxlength="80"', $campo[0]);
    }

    public function test_x_model_tambien_va_al_elemento_modelable(): void
    {
        $html = $this->render('<x-zygma-autocomplete x-model="ciudad" />');

        $this->assertMatchesRegularExpression('/x-modelable="model"\s+x-model="ciudad"/', $html);
    }

    public function test_las_sugerencias_viajan_en_json_sin_poder_cerrar_la_etiqueta(): void
    {
        $html = Blade::render('<x-zygma-autocomplete :options="$o" />', ['o' => ['</script><b>', ['value' => 'Renta', 'description' => '12 movimientos']]]);

        $this->assertSame(1, preg_match('/data-zygma-autocomplete-options>(.*?)<\/script>/s', $html, $m));
        $this->assertSame(
            ['</script><b>', ['value' => 'Renta', 'description' => '12 movimientos']],
            json_decode($m[1], associative: true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_strict_y_search_using_llegan_al_componente_de_alpine(): void
    {
        $this->assertStringContainsString('strict: false, searchUsing: null', $this->render('<x-zygma-autocomplete />'));
        $this->assertStringContainsString("strict: true, searchUsing: 'sugerir'", $this->render('<x-zygma-autocomplete strict search-using="sugerir" />'));
    }

    public function test_pinta_el_error_que_lleva_el_nombre_de_su_enlace(): void
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag(['form.description' => ['Escribe una descripción.']]));
        View::share('errors', $bolsa);

        try {
            $conEnlace = $this->render('<x-zygma-autocomplete wire:model="form.description" />');
            $sinEnlace = $this->render('<x-zygma-autocomplete />');
        } finally {
            View::share('errors', new ViewErrorBag);
        }

        $this->assertStringContainsString('Escribe una descripción.', $conEnlace);
        $this->assertStringContainsString('zygma-campo-invalid', $conEnlace);
        $this->assertStringContainsString('aria-invalid="true"', $conEnlace);

        // Sin enlace no hay campo que buscar: no se cuelga el error de otro.
        $this->assertStringNotContainsString('Escribe una descripción.', $sinEnlace);
    }

    /**
     * Las hojas son las del campo y las del desplegable, una vez por página
     * aunque convivan un campo de texto y dos con sugerencias.
     */
    public function test_cada_hoja_y_el_js_entran_una_sola_vez(): void
    {
        $html = Blade::render('<x-zygma-input /><x-zygma-autocomplete /><x-zygma-autocomplete />');

        $this->assertSame(1, substr_count($html, '.zygma-campo-caja {'));
        $this->assertSame(1, substr_count($html, ':where(.zygma-select-panel) {'));
        $this->assertSame(1, substr_count($html, 'Alpine.data('));
    }

    public function test_el_obligatorio_marca_el_rotulo(): void
    {
        $html = $this->render('<x-zygma-autocomplete label="Nombre" required />');

        $this->assertStringContainsString('aria-hidden="true">*</span>', $html);
        $this->assertStringContainsString(__('zygma-ui::autocomplete.required'), $html);
    }

    public function test_el_chico_mide_lo_que_el_campo_chico(): void
    {
        $this->assertStringContainsString('h-8 rounded-lg px-2.5', $this->render('<x-zygma-autocomplete size="sm" />'));
        $this->assertStringContainsString('h-9 rounded-md px-3', $this->render('<x-zygma-autocomplete />'));
    }

    /**
     * El id sale del dato: uno al azar cambiaba en cada render, el morph de
     * Livewire tomaba el campo por otro y lo reemplazaba, y con `.live` se
     * perdía el foco a media escritura.
     */
    public function test_el_id_es_el_mismo_en_cada_render(): void
    {
        $this->assertStringContainsString('id="zygma-autocomplete-formdescription"', Blade::render('<x-zygma-autocomplete wire:model="form.description" />'));
        $this->assertStringContainsString('id="zygma-autocomplete-formdescription"', Blade::render('<x-zygma-autocomplete wire:model="form.description" />'));
    }

    /** Un ancho en `class` gana al de siempre, como en el campo y el select. */
    public function test_un_ancho_en_class_gana_al_w_full(): void
    {
        $this->assertSame(1, preg_match('/<div class="([^"]*)" wire:ignore\.self>/', Blade::render('<x-zygma-autocomplete class="w-56" />'), $m));
        $this->assertSame('w-56', trim($m[1]));
    }
}
