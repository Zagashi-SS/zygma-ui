{{--
    Elegir un país: el desplegable con búsqueda, con los 249 de ISO 3166-1 en
    el idioma de la aplicación y Latinoamérica primero. Lo que viaja por
    `wire:model` es el código ISO de dos letras: «MX».

    Es <x-zygma-select searchable> con las opciones ya puestas, así que sus
    props valen aquí. `countries` limita la lista a esos códigos, sin grupos.
    Sin bandera: entre 249, la que encuentra es la búsqueda, que ignora los
    acentos —«peru» encuentra Perú—.
--}}
@props([
    'countries' => null,
])

<x-zygma-select searchable :group-in-label="false" :options="\Zygma\Ui\Support\Paises::opciones($countries)" {{ $attributes->merge(['placeholder' => __('zygma-ui::country.placeholder')]) }} />
