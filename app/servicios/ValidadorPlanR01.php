<?php
declare(strict_types=1);
final class ValidadorPlanR01 {
    public const ADVERTENCIA='El plan no garantiza una solicitud de cotización.';
    public const CANAL='https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores';
    private const HITOS=['registro'=>'/\b(registr\w*|inscri\w*)/iu','categoría'=>'/categor[ií]a|clasificaci[oó]n/iu','interlocutor'=>'/interlocutor|responsable|[áa]rea pertinente/iu','presentación'=>'/presentaci[oó]n|presentar|ficha t[eé]cnica/iu','evaluación'=>'/evaluaci[oó]n|evaluar|homologaci[oó]n/iu','solicitud de cotización'=>'/solicitud de cotizaci[oó]n|\bRFQ\b/iu'];
    public static function longitud(string $s): int { return preg_match_all('/./us',$s) ?: 0; }
    public static function validar(string $json, callable $cita, callable $destino): array {
        if(strlen($json)>50000) throw new InvalidArgumentException('JSON demasiado largo.');
        try {
            $obj=json_decode($json,false,32,JSON_THROW_ON_ERROR);
            if(!is_object($obj)||!is_array($obj->plan_r01??null)||!is_array($obj->vacios_que_limitan_el_plan??null))
                throw new InvalidArgumentException('Se requiere un objeto con listas de pasos y vacíos.');
            foreach($obj->plan_r01 as $paso){
                if(!is_object($paso)||!is_array($paso->afirmaciones_citadas??null))
                    throw new InvalidArgumentException('Cada paso debe ser un objeto con una lista de citas.');
            }
            $p=json_decode($json,true,32,JSON_THROW_ON_ERROR);
        } catch(JsonException) {throw new InvalidArgumentException('JSON inválido. Pega solo el objeto JSON, sin Markdown.');}
        if(!is_array($p)||($p['advertencia']??null)!==self::ADVERTENCIA) throw new InvalidArgumentException('Falta la advertencia textual obligatoria.');
        $pasos=$p['plan_r01']??null;
        if(!is_array($pasos)||!array_is_list($pasos)||count($pasos)<5||count($pasos)>8) throw new InvalidArgumentException('El plan debe tener entre 5 y 8 pasos.');
        $vacios=$p['vacios_que_limitan_el_plan']??null;
        if(!is_array($vacios)||!array_is_list($vacios)) throw new InvalidArgumentException('Falta la lista de vacíos.');
        foreach($vacios as $v) if(!is_string($v)||trim($v)==='') throw new InvalidArgumentException('Vacío inválido.');
        $hitos=[];
        foreach($pasos as $i=>$s) {
            $n=$i+1; $error=static function(string $m) use($n): never {throw new InvalidArgumentException("Paso $n: $m");};
            if(!is_array($s)||($s['paso']??null)!==$n) $error('numeración consecutiva desde 1 requerida.');
            foreach(['accion'=>500,'cargo_o_canal'=>200,'confianza'=>50] as $k=>$max) if(!is_string($s[$k]??null)||trim($s[$k])===''||self::longitud($s[$k])>$max) $error("campo $k inválido.");
            if(!in_array($s['pertinencia']??null,['alta','media','baja'],true)) $error('pertinencia debe ser alta, media o baja.');
            if(!is_bool($s['es_verificacion']??null)||!is_bool($s['simulado']??null)) $error('es_verificacion y simulado deben ser booleanos.');
            $refs=$s['afirmaciones_citadas']??null;
            if(!is_array($refs)||!array_is_list($refs)||!$refs||count($refs)>30) $error('faltan citas válidas.');
            $d=$destino($s['cargo_o_canal']); if(!$d) $error('cargo desconocido o canal no oficial. Usa un código de cargo o la URL oficial registrada.');
            $demo=(bool)$d['simulado']; $requiereVerificacion=false; $relacionada=!isset($d['cargo_id']); $canalCitado=false; $usadas=[];
            foreach($refs as $ref) {
                if(!is_string($ref)||!preg_match('/^(?:DEMO-)?AF-[1-9][0-9]*$/D',$ref)||isset($usadas[$ref])) $error('código de afirmación inválido o duplicado.');
                $usadas[$ref]=true; $a=$cita($ref); if(!$a) $error("cita inexistente, histórica o con prefijo incorrecto: $ref.");
                if($s['confianza']!==$a['estado_evidencia']) $error('confianza debe coincidir con el estado de evidencia de todas las citas; separa pasos de estados distintos.');
                $demo=$demo||(bool)$a['simulado'];
                if(isset($d['cargo_id'])&&($a['sujeto_tipo']==='cargo'&&(int)$a['sujeto_id']===(int)$d['cargo_id'])) $relacionada=true;
                if(($a['canal_oficial']??false)) $canalCitado=true;
                if(in_array($a['estado_evidencia'],['sugerido_preverix','pendiente_conflicto'],true)||$a['estado_vigencia']!=='vigente') $requiereVerificacion=true;
            }
            if(!$relacionada) $error('el cargo necesita al menos una afirmación propia.');
            if(!isset($d['cargo_id'])&&!$canalCitado) $error('el canal necesita una cita oficial que lo respalde.');
            if($requiereVerificacion&&!$s['es_verificacion']) $error('evidencia sugerida, pendiente o sin vigencia requiere verificación.');
            if($demo&&!$s['simulado']) $error('el paso usa registros DEMO y debe marcarse simulado.');
            if(preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',$s['accion'])) $error('no se permiten correos personales ni inventados.');
            if(preg_match('/(?:\+?\d[\s().-]*){8,}/u',$s['accion'])) $error('no se permiten números de teléfono personales.');
            if(preg_match('/LinkedIn|WhatsApp|Facebook|Instagram|Telegram|https?:\/\/(?!www\.lasbambas\.com\/)/iu',$s['accion'])) $error('usa únicamente el canal oficial registrado.');
            if($requiereVerificacion && preg_match('/\b(contactar|escribirle|llamar|enviar|contacta|llama|envía)\b/iu',$s['accion'])) $error('la evidencia exige verificar antes de contactar.');
            foreach(self::HITOS as $h=>$patron) if(preg_match($patron,$s['accion'])) $hitos[$h]=true;
        }
        $faltan=array_diff(array_keys(self::HITOS),array_keys($hitos));
        if($faltan) throw new InvalidArgumentException('Faltan hitos R01: '.implode(', ',$faltan).'.');
        return $p;
    }
    public static function codigo(array $a): string {return ((int)$a['simulado']?'DEMO-':'').'AF-'.$a['id'];}
    public static function cita(PDO $pdo,string $ref): ?array {
        $id=(int)substr($ref,strrpos($ref,'-')+1);
        $q=$pdo->prepare("SELECT a.*, f.es_simulada AS simulado, f.referencia, f.es_oficial_cliente FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id WHERE a.id=? AND a.es_historico=0 AND a.estado_vigencia<>'historico'"); $q->execute([$id]); $a=$q->fetch();
        if(!$a||self::codigo($a)!==$ref) return null;
        $a['canal_oficial']=(bool)$a['es_oficial_cliente']&&$a['referencia']===self::CANAL&&$a['sujeto_tipo']==='organizacion'; return $a;
    }
    public static function destino(PDO $pdo,string $codigo): ?array {
        if($codigo===self::CANAL) { $q=$pdo->prepare('SELECT id FROM fuente WHERE referencia=? AND es_oficial_cliente=1 AND es_simulada=0');$q->execute([$codigo]); return $q->fetchColumn()?['simulado'=>false]:null; }
        $q=$pdo->prepare('SELECT id AS cargo_id,es_simulado AS simulado FROM cargo WHERE codigo=?');$q->execute([$codigo]); return $q->fetch()?:null;
    }
    public static function desdeBase(PDO $pdo,string $json): array {return self::validar($json,fn($r)=>self::cita($pdo,$r),fn($d)=>self::destino($pdo,$d));}
}
