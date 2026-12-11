{{--
    Una CURP: 18 caracteres en mayúsculas, con un contador y una pista que
    va descifrando la fecha, el sexo y el estado mientras se escribe. Es el
    campo de texto en modo `mx="curp"`.

    Al completarla, o al salir, da el veredicto de `Rules\Curp`: la forma,
    que la fecha exista y el dígito verificador. Con `birth-from` —una
    expresión de JS, como `$wire.datos.fecha_nacimiento`— avisa si la fecha
    no coincide.
--}}
@props([
    'birthFrom' => null,
])

<x-zygma-input mx="curp" :birth-from="$birthFrom" {{ $attributes }} />
