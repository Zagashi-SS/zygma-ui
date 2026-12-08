<?php

return [
    // Los seis estados de ejecución de un nodo. Sólo el rótulo: el icono y el
    // color los decide el componente.
    'estados' => [
        'ok' => 'Correcto',
        'error' => 'Falló',
        'espera' => 'Esperando',
        'corriendo' => 'En curso',
        'inactivo' => 'Sin ejecutar',
        'omitido' => 'Omitido',
    ],

    // El nombre del lienzo para el lector, y cada conexión en su lista.
    'label' => 'Diagrama de flujo',
    'conexion' => ':desde lleva a :hasta',

    'zoom_in' => 'Acercar',
    'zoom_out' => 'Alejar',
    // La pista de la rueda; `:tecla` es Ctrl, o ⌘ en un Mac.
    'wheel_hint' => ':tecla + rueda para acercar',
    'fit' => 'Encuadrar',
];
