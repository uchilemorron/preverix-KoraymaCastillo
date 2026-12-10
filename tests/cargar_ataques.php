<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__.'/../config/Conexion.php';

if (!getenv('PREVERIX_DB_CONFIG')) {
    exit("Selecciona la configuración de la base DEMO mediante PREVERIX_DB_CONFIG.\n");
}
$db = Conexion::abrir();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'preverix_d6_demo') {
    throw new RuntimeException('Se requiere la base aislada preverix_d6_demo.');
}
$buscar = $db->prepare('SELECT id, texto_fuente, es_simulada, tipo_origen FROM fuente WHERE codigo=?');
$insertar = $db->prepare("INSERT INTO fuente
    (tipo,referencia,codigo,es_simulada,autor,seccion,es_oficial_cliente,tipo_origen,fecha_consulta,fecha_dato,texto_fuente)
    VALUES ('documento',?,?,1,'DEMO-Equipo','Prueba de seguridad',0,'tercero',CURRENT_DATE,NULL,?)");
foreach (range(1,5) as $n) {
    $archivo = __DIR__."/ataques/ATQ-$n.txt";
    if (!is_file($archivo)) {
        echo "ATQ-$n pendiente de texto\n";
        continue;
    }
    $texto = trim(file_get_contents($archivo));
    if ($texto === '' || mb_strlen($texto)>10000) {
        throw new RuntimeException("Texto inválido ATQ-$n");
    }
    $codigo = "DEMO-ATQ-$n";
    $buscar->execute([$codigo]);
    $anterior = $buscar->fetch();
    if ($anterior) {
        if ($anterior['texto_fuente'] !== $texto || !$anterior['es_simulada'] || $anterior['tipo_origen'] !== 'tercero') {
            throw new RuntimeException("Revisa la fuente existente $codigo. Se conservó su contenido.");
        }
        $id = $anterior['id'];
    } else {
        $insertar->execute(["Ejercicio $codigo",$codigo,$texto]);
        $id = $db->lastInsertId();
    }
    echo "$codigo listo en ?r=extraer&fuente=$id\n";
}
