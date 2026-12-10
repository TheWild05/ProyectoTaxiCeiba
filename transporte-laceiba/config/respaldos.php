<?php

return [

    // Ruta completa de mysqldump. Si se deja vacia, se busca sola en los lugares comunes.
    'mysqldump' => env('MYSQLDUMP_PATH'),

    // Cuantos respaldos se guardan; al crear uno nuevo se borran los mas viejos
    'conservar' => (int) env('RESPALDOS_CONSERVAR', 7),

];
