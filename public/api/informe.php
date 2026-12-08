<?php
require __DIR__.'/comun.php';metodo('POST');$x=jsonEntrada();$s=$x['resumen']??null;
if(!is_string($s)||trim($s)===''||preg_match_all('/./us',$s)>1000)responder(['error'=>'El resumen debe tener de 1 a 1000 caracteres.'],422);
try{$pdo=Conexion::abrir();$q=$pdo->prepare('INSERT INTO informe_auditoria (resumen) VALUES (?)');$q->execute([$s]);responder(['guardado'=>true,'id'=>(int)$pdo->lastInsertId()],201);}catch(Throwable $e){errorApi($e);}
