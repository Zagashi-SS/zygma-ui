<?php

declare(strict_types=1);

namespace Zygma\Ui\Concerns;

use Zygma\Ui\Support\Toast;

/**
 * Lanza un toast desde un componente Livewire:
 *
 *     $this->toast()->success('Contacto guardado', 'Ana Torres ya está en tu lista.')->send();
 *
 * No depende de Livewire: solo usa el `dispatch()` de quien lo lleva y la
 * sesión. Lo pinta `<x-zygma-toast>`, puesto una vez en el layout.
 *
 * Es `protected` y no `public` como en TallStackUI: Livewire publica cada
 * método público como una acción que el navegador puede llamar.
 */
trait Toasts
{
    protected function toast(): Toast
    {
        return new Toast($this);
    }
}
