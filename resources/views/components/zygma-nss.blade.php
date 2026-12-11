{{--
    Un número de seguro social del IMSS: 11 dígitos con su verificador. Es el
    campo de texto en modo `mx="nss"`, con teclado numérico.

    Viaja como cadena: hay ceros a la izquierda. Con `birth-from` avisa si los
    dígitos 5 y 6 no son el año de nacimiento. Para validar al guardar,
    `Rules\Nss`.
--}}
@props([
    'birthFrom' => null,
])

<x-zygma-input mx="nss" :birth-from="$birthFrom" {{ $attributes }} />
