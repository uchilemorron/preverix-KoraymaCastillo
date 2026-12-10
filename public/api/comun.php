<?php
declare(strict_types=1);
ini_set('display_errors', '0');
if (getenv('PREVERIX_PUBLICO') === '1') {
    http_response_code(403);
    exit;
}
// Flujo local: no exponer estos endpoints a Internet. No acepta solicitudes del navegador de otros orígenes.
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
function responder(array $datos,int $codigo=200): never {http_response_code($codigo);echo json_encode($datos,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);exit;}
if(!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1','::ffff:127.0.0.1'],true)||isset($_SERVER['HTTP_ORIGIN'])) responder(['error'=>'Solo n8n local.'],403);
$raiz=dirname(__DIR__,2);
require_once $raiz.'/config/Conexion.php';
require_once $raiz.'/app/servicios/AuditorDia5.php';
function metodo(string $esperado): void {if(($_SERVER['REQUEST_METHOD']??'')!==$esperado){header('Allow: '.$esperado);responder(['error'=>'Método no permitido'],405);}}
function jsonEntrada(): array {if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))responder(['error'=>'Se requiere application/json'],415);$raw=file_get_contents('php://input',false,null,0,60000);try{$x=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException){responder(['error'=>'JSON inválido'],400);}if(!is_array($x))responder(['error'=>'Se requiere un objeto JSON'],400);return $x;}
function errorApi(Throwable $e): never {error_log('PREVERIX API: '.get_class($e).' ('.$e->getCode().')');responder(['error'=>'No se pudo completar la operación. Revisa configuración local y logs.'],503);}
