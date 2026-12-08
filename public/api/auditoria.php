<?php
require __DIR__.'/comun.php';metodo('GET');
try{responder(AuditorDia5::ejecutar(Conexion::abrir()));}catch(Throwable $e){errorApi($e);}
