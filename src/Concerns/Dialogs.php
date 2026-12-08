<?php

declare(strict_types=1);

namespace Zygma\Ui\Concerns;

use Zygma\Ui\Support\Dialog;

/**
 * Lanza un diálogo desde un componente Livewire, el gemelo de `Toasts`:
 *
 *     $this->dialog()->question('¿Eliminar contacto?')->confirm('Eliminar', 'delete', $id)->cancel('Cancelar')->send();
 *
 * Lo pinta `<x-zygma-dialogs>`, puesto una vez en el layout.
 *
 * Es `protected` y no `public` como en TallStackUI: Livewire publica cada
 * método público como una acción que el navegador puede llamar.
 */
trait Dialogs
{
    protected function dialog(): Dialog
    {
        return new Dialog($this);
    }
}
