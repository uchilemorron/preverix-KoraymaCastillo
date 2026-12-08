<?php
// Trazos locales de presentación. Cada símbolo se acompaña de texto visible.
$icono = static function (string $tipo): string {
    $trazo = match ($tipo) {
        'mapa'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'personas'=>'M15 20v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M12 7a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0 M16 4a3.5 3.5 0 0 1 0 7m1 3q5 0 5 6',
        'alerta'=>'M12 3 2 20h20L12 3z M12 9v5m0 3h.01',
        'ok'=>'M21 12a9 9 0 1 1-9-9 9 9 0 0 1 9 9 M8 12l3 3 5-6',
        'reloj'=>'M21 12a9 9 0 1 1-9-9 9 9 0 0 1 9 9 M12 7v5l3 2',
        'imprimir'=>'M6 8V3h12v5M6 17H3V9h18v8h-3M6 14h12v7H6z M17 11h1',
        'ruta'=>'M5 5h11a4 4 0 0 1 0 8H8a3 3 0 0 0 0 6h12m-3-3 3 3-3 3 M6 5a2 2 0 1 1-4 0 2 2 0 0 1 4 0',
        'mina'=>'M2 20 10 5l5 8 3-5 5 12H2z M7 11l3 2 2-2',
        default=>'M5 2h9l5 5v15H5z M14 2v6h5 M9 12h6m-6 4h6',
    };
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$trazo.'"/></svg>';
};
