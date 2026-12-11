{{--
    Un RFC: 13 caracteres la persona física y 12 la moral, en mayúsculas.
    Es el campo de texto en modo `mx="rfc"`.

    `type` es `fisica` o `moral`; sin él, las dos. El dígito verificador que
    no cuadra es aviso y no error: el SAT tiene RFC vigentes así. Con
    `curp-from` o `birth-from` avisa si la fecha no coincide. Para validar al
    guardar, `Rules\Rfc`.
--}}
@props([
    'type' => null,
    'curpFrom' => null,
    'birthFrom' => null,
])

<x-zygma-input mx="rfc" :mx-kind="$type" :curp-from="$curpFrom" :birth-from="$birthFrom" {{ $attributes }} />
