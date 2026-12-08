<?php
declare(strict_types=1);
final class PlanR01 {
    public static function aceptar(PDO $pdo,string $json): int {
        $pdo->beginTransaction();
        try {
            $plan=ValidadorPlanR01::desdeBase($pdo,$json);
            $normal=json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); $hash=hash('sha256',$normal);
            $q=$pdo->prepare('SELECT id FROM plan_r01 WHERE huella=?');$q->execute([$hash]);$id=$q->fetchColumn();
            if($id){$pdo->commit();return (int)$id;}
            $q=$pdo->prepare('INSERT INTO plan_r01 (propuesta,huella) VALUES (?,?)');$q->execute([$normal,$hash]);$id=(int)$pdo->lastInsertId();
            $q=$pdo->prepare("INSERT INTO accion (paso,cargo_id,canal,objetivo,responsable,fecha_prevista,estado,pertinencia,confianza,es_sugerida,plan_r01_id,confianza_evidencia,es_verificacion,simulado) VALUES (?,?,?,?, 'DEMO-Responsable',CURRENT_DATE,'pendiente',?,?,1,?,?,?,?)");
            $e=$pdo->prepare('INSERT INTO accion_evidencia (accion_id,afirmacion_id) VALUES (?,?)');
            foreach($plan['plan_r01'] as $s){
                $d=ValidadorPlanR01::destino($pdo,$s['cargo_o_canal']);
                $conf=match($s['confianza']){'confirmado_cliente','corroborado_independiente'=>'alta','declarado_profesional','reportado_tercero','validado_usuario'=>'media',default=>'baja'};
                $q->execute([$s['paso'],$d['cargo_id']??null,ValidadorPlanR01::CANAL,$s['accion'],$s['pertinencia'],$conf,$id,$s['confianza'],(int)$s['es_verificacion'],(int)$s['simulado']]);
                $accion=(int)$pdo->lastInsertId();foreach($s['afirmaciones_citadas'] as $r){$a=ValidadorPlanR01::cita($pdo,$r);$e->execute([$accion,$a['id']]);}
            }
            $pdo->commit();return $id;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public static function ultimo(PDO $pdo): ?array {
        $p=$pdo->query('SELECT * FROM plan_r01 ORDER BY id DESC LIMIT 1')->fetch(); if(!$p)return null;
        $p['propuesta']=json_decode($p['propuesta'],true,32,JSON_THROW_ON_ERROR);
        $q=$pdo->prepare('SELECT * FROM accion WHERE plan_r01_id=? ORDER BY paso');$q->execute([$p['id']]);$p['acciones']=$q->fetchAll();
        return $p;
    }
}
