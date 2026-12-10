<?php

declare(strict_types=1);

ini_set('display_errors', '0');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
set_exception_handler(static function (Throwable $error): void {
    error_log('PREVERIX: '.get_class($error).' ('.$error->getCode().')');
    http_response_code(500);
    echo 'No fue posible completar la solicitud. Inténtalo de nuevo.';
});

$raiz = dirname(__DIR__);
require $raiz . '/app/helpers.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
]);
tokenCsrf();

$menu = [
    'expediente' => 'P1 Expediente',
    'directorio' => 'P2 Directorio',
    'detalle' => 'P3 Detalle',
    'evidencias' => 'P4 Evidencias',
    'rechazos' => 'Rechazos',
    'extraer' => 'Extraer',
    'auditoria' => 'Auditoría y mapa',
    'plan' => 'Importar plan',
    'reporte' => 'Reporte R01',
    'informes' => 'Informes',
];
$ruta = $_GET['r'] ?? null;
$metodo = $_SERVER['REQUEST_METHOD'];
$datos = ['menu' => $menu, 'ruta' => $ruta];

if ($ruta !== null && (!is_string($ruta) || !isset($menu[$ruta]))) {
    http_response_code(404);
    render('aviso', $datos + ['titulo' => 'Página no encontrada', 'descripcion' => 'Vuelve al inicio o elige una opción del menú.']);
    return;
}

if ($metodo === 'POST' && !validarCsrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    render('aviso', $datos + ['titulo' => 'Solicitud rechazada', 'descripcion' => 'Vuelve a abrir la página antes de enviar el formulario.']);
    return;
}

if (in_array($ruta, ['auditoria','plan','reporte','informes'], true)) {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/servicios/AuditorDia5.php';
    require $raiz . '/app/servicios/ValidadorPlanR01.php';
    require $raiz . '/app/servicios/PlanR01.php';
    require $raiz . '/app/controladores/Dia5Controlador.php';
    try {
        if (!in_array($metodo, ['GET','HEAD','POST'], true) || ($metodo === 'POST' && !in_array($ruta,['auditoria','plan'],true))) {
            http_response_code(405); render('aviso',$datos + ['titulo'=>'Método no permitido','descripcion'=>'Usa el formulario correspondiente.']); return;
        }
        (new Dia5Controlador(Conexion::abrir()))->atender($datos,$ruta,$metodo === 'POST' ? $_POST : null);
    } catch (Throwable $excepcion) {
        http_response_code(503);
        render('aviso',$datos + ['titulo'=>'Día 5 no disponible','descripcion'=>'No se pudo consultar el expediente. Inténtalo de nuevo.']);
    }
    return;
}

if ($ruta === 'expediente' && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/repositorios/ExpedienteRepositorio.php';
    require $raiz . '/app/repositorios/CeldaMatrizRepositorio.php';
    require $raiz . '/app/controladores/ExpedienteControlador.php';

    try {
        $pdo = Conexion::abrir();
        $controlador = new ExpedienteControlador(new ExpedienteRepositorio($pdo), new CeldaMatrizRepositorio($pdo));
        $controlador->atender($datos, $metodo === 'POST' ? $_POST : null);
    } catch (RuntimeException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Expediente no disponible',
            'descripcion' => 'Comprueba la conexión a MySQL y que el esquema de PREVERIX esté importado.',
        ]);
    }
    return;
}

if ($ruta === 'evidencias' && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/repositorios/AfirmacionRepositorio.php';
    require $raiz . '/app/repositorios/DetalleRepositorio.php';
    require $raiz . '/app/repositorios/FuenteRepositorio.php';
    require $raiz . '/app/servicios/ValidadorAfirmacion.php';
    require $raiz . '/app/servicios/ValidadorEstadoEvidencia.php';
    require $raiz . '/app/controladores/EvidenciasControlador.php';

    try {
        $pdo = Conexion::abrir();
        $afirmaciones = new AfirmacionRepositorio($pdo);
        $fuentes = new FuenteRepositorio($pdo);
        $controlador = new EvidenciasControlador(
            new DetalleRepositorio($pdo),
            $fuentes,
            $afirmaciones,
            new ValidadorAfirmacion($fuentes, $afirmaciones),
            new ValidadorEstadoEvidencia(),
        );
        $controlador->atender($datos, $_GET, $metodo === 'POST' ? $_POST : null);
    } catch (RuntimeException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Evidencias no disponibles',
            'descripcion' => 'No fue posible completar la solicitud. Comprueba la conexión a MySQL e inténtalo de nuevo.',
        ]);
    }
    return;
}

if ($ruta === 'extraer' && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/servicios/ClienteIA.php';
    require $raiz . '/app/servicios/Verificador.php';
    require $raiz . '/app/servicios/Extractor.php';
    require $raiz . '/app/controladores/ExtractorControlador.php';

    try {
        $pdo = Conexion::abrir();
        $controlador = new ExtractorControlador(new Extractor($pdo, new ClienteIA($raiz), new Verificador($pdo), $raiz));
        $controlador->atender($datos, $_GET, $metodo === 'POST' ? $_POST : null);
    } catch (RuntimeException | PDOException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Extractor no disponible',
            'descripcion' => 'El extractor no está disponible en este momento.',
        ]);
    }
    return;
}

if ($metodo !== 'GET' && $metodo !== 'HEAD') {
    http_response_code(405);
    header(in_array($ruta, ['expediente', 'evidencias'], true) ? 'Allow: GET, HEAD, POST' : 'Allow: GET, HEAD');
    render('aviso', $datos + ['titulo' => 'Método no permitido', 'descripcion' => 'Esta ruta aún no admite envíos.']);
    return;
}

if ($ruta === 'directorio') {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/repositorios/DirectorioRepositorio.php';
    require $raiz . '/app/controladores/DirectorioControlador.php';

    try {
        $controlador = new DirectorioControlador(new DirectorioRepositorio(Conexion::abrir()));
        $controlador->atender($datos, $_GET);
    } catch (RuntimeException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Directorio no disponible',
            'descripcion' => 'Comprueba la conexión a MySQL y que el esquema de PREVERIX esté importado.',
        ]);
    }
    return;
}

if ($ruta === 'detalle') {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/repositorios/DetalleRepositorio.php';
    require $raiz . '/app/repositorios/AfirmacionRepositorio.php';
    require $raiz . '/app/controladores/DetalleControlador.php';

    try {
        $pdo = Conexion::abrir();
        $controlador = new DetalleControlador(new DetalleRepositorio($pdo), new AfirmacionRepositorio($pdo));
        $controlador->atender($datos, $_GET);
    } catch (RuntimeException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Detalle no disponible',
            'descripcion' => 'Comprueba la conexión a MySQL y que el esquema de PREVERIX esté importado.',
        ]);
    }
    return;
}

if ($ruta === 'rechazos') {
    require $raiz . '/config/Conexion.php';
    require $raiz . '/app/repositorios/AfirmacionRepositorio.php';
    require $raiz . '/app/controladores/RechazosControlador.php';

    try {
        $controlador = new RechazosControlador(new AfirmacionRepositorio(Conexion::abrir()));
        $controlador->atender($datos);
    } catch (RuntimeException $excepcion) {
        http_response_code(503);
        render('aviso', $datos + [
            'titulo' => 'Registro de rechazos no disponible',
            'descripcion' => 'Comprueba la conexión a MySQL e inténtalo de nuevo.',
        ]);
    }
    return;
}

if ($ruta !== null) {
    http_response_code(501);
    render('aviso', $datos + ['titulo' => $menu[$ruta], 'descripcion' => 'La sección no está disponible. Vuelve al inicio o elige otra opción del menú.']);
    return;
}

require $raiz . '/config/Conexion.php';
require $raiz . '/app/repositorios/InicioRepositorio.php';

try {
    $conteos = (new InicioRepositorio(Conexion::abrir()))->contar();
    $mensajeError = null;
} catch (RuntimeException $excepcion) {
    http_response_code(503);
    $conteos = [];
    $mensajeError = 'No se pudo consultar la base de evidencias. Inténtalo de nuevo.';
}

render('inicio', $datos + [
    'titulo' => 'Resumen de la base de evidencias',
    'descripcion' => 'Consulta cuántos registros hay en las tablas principales de PREVERIX.',
    'conteos' => $conteos,
    'mensajeError' => $mensajeError,
]);
