<?php

return [
    // The six run states of a node. Labels only: the icon and the colour are
    // the component's call.
    'estados' => [
        'ok' => 'Success',
        'error' => 'Failed',
        'espera' => 'Waiting',
        'corriendo' => 'Running',
        'inactivo' => 'Not run',
        'omitido' => 'Skipped',
    ],

    // The canvas name for screen readers, and each connection in its list.
    'label' => 'Flow diagram',
    'conexion' => ':desde leads to :hasta',

    'zoom_in' => 'Zoom in',
    'zoom_out' => 'Zoom out',
    // La pista de la rueda; `:tecla` es Ctrl, o ⌘ en un Mac.
    'wheel_hint' => ':tecla + scroll to zoom',
    'fit' => 'Fit',
];
