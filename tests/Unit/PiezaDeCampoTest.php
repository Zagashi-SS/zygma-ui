<?php

declare(strict_types=1);

namespace Zygma\Ui\Tests\Unit;

use Zygma\Ui\Tests\TestCase;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Lo que comparten los campos de formulario (DUI-55): de dónde sale su id y
 * cómo se enlazan con su error y su pista.
 *
 * El id importa más de lo que parece. Uno nuevo en cada render hace que el
 * morph de Livewire tome el campo por otro y lo reemplace: se pierde el foco y
 * lo tecleado. Y el `for` del rótulo y el `aria-describedby` apuntan a él.
 */
class PiezaDeCampoTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function camposSinWireModel(): array
    {
        return [
            'campo con x-model' => ['<x-zygma-input x-model="borrador" />', 'zygma-input-borrador'],
            'select con x-model' => ['<x-zygma-select x-model="borrador" :options="[]" />', 'zygma-select-borrador'],
            'autocompletar con x-model' => ['<x-zygma-autocomplete x-model="borrador" />', 'zygma-autocomplete-borrador'],
            'combobox con x-model' => ['<x-zygma-combobox x-model="borrador" />', 'zygma-combobox-borrador'],
            'fecha con x-model' => ['<x-zygma-date x-model="borrador" />', 'zygma-date-borrador'],
            'color con x-model' => ['<x-zygma-color x-model="borrador" />', 'zygma-color-borrador'],
            'casilla con x-model' => ['<x-zygma-checkbox x-model="borrador" />', 'zygma-checkbox-borrador'],
            'campo con name' => ['<x-zygma-input name="alias" />', 'zygma-input-alias'],
            'lista con wire:model' => ['<x-zygma-roster wire:model="persona" :options="[1 => \'Ana\']" />', 'zygma-roster-persona'],
        ];
    }

    /** Sin `wire:model`, el id sale de lo siguiente que nombra el dato, nunca del azar. */
    #[DataProvider('camposSinWireModel')]
    public function test_el_id_sale_del_dato_y_no_del_azar(string $blade, string $id): void
    {
        // El roster no lleva `id`: el suyo nombra el grupo de radios (`name`).
        $this->assertStringContainsString('="'.$id, Blade::render($blade));
    }

    /** `$errors` lo comparte un middleware con `View::share`; se imita igual. */
    private function conError(string $blade): DOMXPath
    {
        $bolsa = new ViewErrorBag;
        $bolsa->put('default', new MessageBag(['dato' => ['Falta el dato.']]));
        View::share('errors', $bolsa);

        try {
            $html = Blade::render($blade);
        } finally {
            View::share('errors', new ViewErrorBag);
        }

        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);

        return new DOMXPath($dom);
    }

    /** @return array<string, array{string, string}> */
    public static function camposConErrorYPista(): array
    {
        return [
            'campo' => ['<x-zygma-input wire:model="dato" hint="Una pista" />', 'zygma-input-dato'],
            'select' => ['<x-zygma-select wire:model="dato" :options="[]" hint="Una pista" />', 'zygma-select-dato'],
            'autocompletar' => ['<x-zygma-autocomplete wire:model="dato" hint="Una pista" />', 'zygma-autocomplete-dato'],
            'combobox' => ['<x-zygma-combobox wire:model="dato" hint="Una pista" />', 'zygma-combobox-dato'],
            // DUI-62: las fechas no traían ni pista ni error.
            'fecha' => ['<x-zygma-date wire:model="dato" hint="Una pista" />', 'zygma-date-dato'],
            'calendario' => ['<x-zygma-calendar wire:model="dato" hint="Una pista" />', 'zygma-calendar-dato'],
            'color' => ['<x-zygma-color wire:model="dato" hint="Una pista" />', 'zygma-color-dato'],
            'lista' => ['<x-zygma-roster wire:model="dato" :options="[1 => \'Ana\']" hint="Una pista" />', 'zygma-roster-dato'],
        ];
    }

    /**
     * El control dice que no es válido y por qué: su `aria-describedby` apunta
     * al error y a la pista. Sin eso el lector anuncia «no válido» y se calla
     * el motivo.
     */
    #[DataProvider('camposConErrorYPista')]
    public function test_el_control_apunta_a_su_error_y_a_su_pista(string $blade, string $id): void
    {
        $xpath = $this->conError($blade);

        $this->assertSame('Falta el dato.', trim((string) $xpath->query("//*[@id='$id-error']")->item(0)?->textContent));
        $this->assertSame('Una pista', trim((string) $xpath->query("//*[@id='$id-hint']")->item(0)?->textContent));

        $controles = $xpath->query("//*[@aria-describedby='$id-error $id-hint']");
        $this->assertSame(1, $controles->length, 'ningún control apunta a su error y su pista');
        $this->assertSame('true', $controles->item(0)->getAttribute('aria-invalid'));
    }

    /**
     * El interior del pliegue lo pinta Alpine y va bajo `wire:ignore`: lo que
     * cambia con la validación —el error y el borde— tiene que vivir fuera, o
     * no se ve nunca tras un `validate()` fallido. El disparador apunta al
     * error siempre: si el error llega después, la referencia ya está puesta.
     */
    public function test_el_pliegue_ensena_su_error_fuera_de_lo_ignorado(): void
    {
        $xpath = $this->conError('<x-zygma-fold wire:model="dato" :options="[]" />');
        $ignorado = "ancestor-or-self::*[@*[name()='wire:ignore']]";

        $error = $xpath->query("//*[@id='zygma-fold-dato-error']")->item(0);
        $this->assertSame('Falta el dato.', trim((string) $error?->textContent));
        $this->assertSame(0, $xpath->query($ignorado, $error)->length, 'el error quedó bajo wire:ignore');

        $marcado = $xpath->query('//*[@data-invalid]');
        $this->assertSame(1, $marcado->length);
        $this->assertSame(0, $xpath->query($ignorado, $marcado->item(0))->length, 'la marca de inválido quedó bajo wire:ignore');

        $limpio = new DOMXPath(tap(new DOMDocument, fn ($d) => @$d->loadHTML(Blade::render('<x-zygma-fold wire:model="dato" :options="[]" />'))));
        $this->assertSame('zygma-fold-dato-error', $limpio->query("//*[@id='zygma-fold-dato-btn']")->item(0)?->getAttribute('aria-describedby'));
    }
}
