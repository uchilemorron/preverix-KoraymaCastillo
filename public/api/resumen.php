<?php
require __DIR__.'/comun.php';metodo('POST');$x=jsonEntrada();
require $raiz.'/app/servicios/ClienteIA.php';
if(!is_array($x['vacios']??null)||!count($x['vacios']))responder(['error'=>'Sin vacíos para resumir'],422);
try {
    // No reenviar texto arbitrario a la API con la clave de la aplicación.
    $actual=AuditorDia5::ejecutar(Conexion::abrir());
    if ($x != $actual) responder(['error'=>'La auditoría cambió o no coincide. Ejecuta el flujo desde el inicio.'],409);
    responder(['resumen'=>(new ClienteIA($raiz))->resumirAuditoria($actual)]);
} catch(Throwable $e) {errorApi($e);}
