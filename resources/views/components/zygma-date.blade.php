{{--
    La fecha de un formulario (DUI-62), en vez de `type="date"`: el campo por
    secciones del calendario —dd/mm/aaaa, o el formato elegido— en la caja
    del campo de texto, con su rótulo, su pista y su error; y un botón que
    abre el mes en un panel. Lo que viaja por `wire:model` es el día en ISO.

    Es el calendario con `field`: la lectura de lo tecleado, los límites y el
    formato son los suyos, y sus props valen aquí —`min`, `max`, `today`—.
--}}
<x-zygma-calendar field {{ $attributes }} />
