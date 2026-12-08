<?php
declare(strict_types=1);
final class AuditorDia5 {
    public const CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';
    public const LIMITACIONES = 'Solo se revisaron versiones activas no históricas de afirmaciones sobre cargos; no se consultaron fuentes externas. Los registros DEMO son simulados.';
    public static function resultado(array $celdas): array {
        $vacios = [];
        foreach ($celdas as &$c) {
            $c['cargos'] = (int)$c['cargos']; $c['afirmaciones'] = (int)$c['afirmaciones'];
            $c['motivo'] = match($c['estado']) {
                'Sin evidencia' => 'No hay afirmaciones activas no históricas sobre cargos de esta celda.',
                'Solo sugerida' => 'Solo hay evidencia sugerida o pendiente/en conflicto.',
                'Evidencia parcial' => 'Falta evidencia confirmada o corroborada con vigencia acreditada.',
                'No aplica' => 'Celda marcada como no aplicable.',
                default => 'Existe evidencia confirmada o corroborada vigente.'
            };
            $c['tarea_correctiva'] = '';
            if (in_array($c['estado'], ['Sin evidencia','Solo sugerida','Evidencia parcial'], true)) {
                $c['tarea_correctiva'] = 'Revisar fuentes oficiales públicas para verificar cargos de '.str_replace('_',' ',$c['familia_funcional']).' / '.str_replace('_',' ',$c['nivel']).'.';
                if ($c['consultas_d0'] !== '') $c['tarea_correctiva'] .= ' Consultas previstas D0: '.$c['consultas_d0'];
                if ($c['consultas_registradas'] !== '') $c['tarea_correctiva'] .= ' Revisar consultas registradas: '.$c['consultas_registradas'];
                $vacios[] = $c;
            }
        }
        unset($c);
        return ['celdas'=>$celdas,'vacios'=>$vacios,'total_vacios'=>count($vacios),'limitaciones'=>self::LIMITACIONES,'mensaje'=>$vacios ? 'Vacíos detectados: '.count($vacios) : self::CIERRE];
    }
    public static function ejecutar(PDO $pdo): array {
        return self::resultado($pdo->query("SELECT * FROM v_auditoria_dia5 ORDER BY COALESCE(orden_critico,999), FIELD(prioridad,'alta','media','baja'),celda_matriz_id")->fetchAll());
    }
    // A2: datos explícitamente simulados. La cobertura completa es transitoria y se revierte.
    public static function pruebaA2(PDO $pdo, bool $todas): array {
        $pdo->beginTransaction();
        try {
            $vacios = self::ejecutar($pdo)['vacios'];
            if (!$vacios) { $resultado=self::ejecutar($pdo); $pdo->rollBack(); return $resultado; }
            if (!$todas) $vacios = array_slice($vacios,0,1);
            $texto='DEMO: en este ejercicio el cargo realiza revisión documental.';
            $q=$pdo->prepare("INSERT INTO fuente (tipo,referencia,codigo,es_simulada,autor,seccion,es_oficial_cliente,tipo_origen,fecha_consulta,fecha_dato,texto_fuente) VALUES ('documento','Ejercicio A2','DEMO-F-A2',1,'DEMO-Autor','Prueba A2',0,'oficial_cliente',CURRENT_DATE,CURRENT_DATE,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
            $q->execute([$texto]); $fuente=(int)$pdo->lastInsertId();
            foreach($vacios as $celda) {
                $q=$pdo->prepare('SELECT id FROM cargo WHERE familia_funcional=? AND nivel=? AND es_simulado=1 ORDER BY id LIMIT 1');
                $q->execute([$celda['familia_funcional'],$celda['nivel']]); $cargo=$q->fetchColumn();
                if (!$cargo) {
                    $q=$pdo->prepare("INSERT INTO cargo (organizacion_id,codigo,es_simulado,titulo_original,idioma_titulo,familia_funcional,nivel,area) VALUES ((SELECT id FROM organizacion LIMIT 1),?,1,'DEMO-Cargo de prueba A2','es',?,?,'DEMO-Área de prueba')");
                    $q->execute(['DEMO-A2-C'.$celda['celda_matriz_id'],$celda['familia_funcional'],$celda['nivel']]); $cargo=$pdo->lastInsertId();
                }
                $q=$pdo->prepare("INSERT INTO afirmacion (linaje_id,version,sujeto_tipo,sujeto_id,atributo,valor,texto_literal,fuente_id,estado_evidencia,estado_vigencia) VALUES (UUID(),1,'cargo',?,'funcion',?,?,?,'confirmado_cliente','vigente')");
                $q->execute([$cargo,'DEMO: revisión documental',$texto,$fuente]);
            }
            $resultado=self::ejecutar($pdo);
            $pdo->rollBack();
            return $resultado;
        } catch(Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }
}
