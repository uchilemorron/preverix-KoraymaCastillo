<?php
declare(strict_types=1);
final class Dia5Controlador {
    public function __construct(private PDO $pdo) {}
    public function atender(array $datos,string $ruta,?array $post): void {
        $datos += ['titulo'=>match($ruta){'auditoria'=>'Auditor y mapa de investigación','plan'=>'Importar plan R01','reporte'=>'Reporte R01',default=>'Informes de auditoría'},'descripcion'=>'PREVERIX · Día 5 · Ruta B'];
        $datos['error']=null;$datos['mensaje']=null;
        if($ruta==='auditoria'){
            $datos['auditoria']=AuditorDia5::ejecutar($this->pdo);$datos['simulacion']=false;
            if($post!==null){
                $modo=$post['modo']??'';
                if(in_array($modo,['una','todas'],true)){
                    $datos['auditoria']=AuditorDia5::pruebaA2($this->pdo,$modo==='todas');
                    $datos['simulacion']=true;
                    $datos['mensaje']=$modo==='todas'?'Simulación A2: las inserciones temporales se revirtieron.':'Prueba A2: se simuló una confirmación en la primera celda con vacío, si existía. Los cambios se revirtieron.';
                }
            }
            $datos['cargos']=$this->pdo->query('SELECT id,codigo,titulo_original,familia_funcional,nivel,es_simulado FROM cargo ORDER BY codigo')->fetchAll();
            render('dia5/auditoria',$datos);return;
        }
        if($ruta==='plan'){
            $datos['json']='';$datos['propuesta']=null;
            if($post!==null){
                $datos['json']=is_string($post['json']??null)?$post['json']:'';
                try{
                    if(($post['modo']??'')==='aceptar'){
                        $huella=hash('sha256',$datos['json']);
                        if(!hash_equals($_SESSION['plan_r01_validado']??'',$huella)) throw new InvalidArgumentException('Primero valida y revisa la propuesta.');
                        $id=PlanR01::aceptar($this->pdo,$datos['json']);unset($_SESSION['plan_r01_validado']);
                        header('Location: '.url('reporte'),true,303);return;
                    }
                    unset($_SESSION['plan_r01_validado']);
                    $datos['propuesta']=ValidadorPlanR01::desdeBase($this->pdo,$datos['json']);
                    $_SESSION['plan_r01_validado']=hash('sha256',$datos['json']);
                }catch(InvalidArgumentException $e){$datos['error']=$e->getMessage();}
            }
            render('dia5/plan',$datos);return;
        }
        if($ruta==='reporte'){
            $datos['auditoria']=AuditorDia5::ejecutar($this->pdo);$datos['cargos']=[];$datos['simulacion']=false;
            $datos['expediente']=$this->pdo->query('SELECT e.*,o.razon_social FROM expediente e JOIN organizacion o ON o.id=e.organizacion_id LIMIT 1')->fetch();
            $datos['plan']=PlanR01::ultimo($this->pdo);
            render('dia5/reporte',$datos);return;
        }
        $datos['informes']=$this->pdo->query('SELECT id,creado_en,resumen FROM informe_auditoria ORDER BY id DESC LIMIT 50')->fetchAll();
        render('dia5/informes',$datos);
    }
}
