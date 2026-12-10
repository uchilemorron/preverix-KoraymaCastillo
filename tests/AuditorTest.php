<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../app/servicios/AuditorDia5.php';

final class AuditorTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec("CREATE TABLE celda_matriz(id INTEGER,familia_funcional,nivel,aplica,prioridad,orden_critico);
            CREATE TABLE cargo(id INTEGER,familia_funcional,nivel);
            CREATE TABLE afirmacion(id INTEGER PRIMARY KEY,sujeto_tipo,sujeto_id INTEGER,es_historico,estado_vigencia,estado_evidencia);
            CREATE TABLE busqueda_celda(celda_matriz_id,consulta);
            INSERT INTO celda_matriz VALUES(1,'compras_bienes','profesional',1,'alta',2);
            INSERT INTO cargo VALUES(1,'compras_bienes','profesional')");
        // Ejecutar la vista real. Adaptar únicamente la concatenación propia de MySQL.
        $sql = file_get_contents(__DIR__.'/../database/dia5.sql');
        $vista = explode('VIEW v_auditoria_dia5 AS', $sql, 2)[1];
        $vista = str_replace("GROUP_CONCAT(DISTINCT b.consulta ORDER BY b.consulta SEPARATOR '; ')",
            'GROUP_CONCAT(DISTINCT b.consulta)', $vista);
        $this->db->exec('CREATE VIEW v_auditoria_dia5 AS '.$vista);
    }

    private function agregar(string $estado, string $vigencia='vigente'): void
    {
        $this->db->prepare("INSERT INTO afirmacion VALUES(NULL,'cargo',1,0,?,?)")->execute([$vigencia,$estado]);
    }

    private function auditar(): array
    {
        $filas = $this->db->query('SELECT * FROM v_auditoria_dia5')->fetchAll(PDO::FETCH_ASSOC);
        return AuditorDia5::resultado($filas);
    }

    public function testSinEvidenciaGeneraTareaConConsultaDelD0(): void
    {
        $r = $this->auditar();
        self::assertSame('Sin evidencia',$r['vacios'][0]['estado']);
        self::assertStringContainsString('goods buyer',$r['vacios'][0]['tarea_correctiva']);
    }

    public function testSugeridaYConflictoSiguenSiendoVacio(): void
    {
        $this->agregar('sugerido_preverix');
        $this->agregar('pendiente_conflicto');
        self::assertSame('Solo sugerida',$this->auditar()['vacios'][0]['estado']);
    }

    public function testConfirmadaVigenteCierraLaCelda(): void
    {
        $this->agregar('confirmado_cliente');
        self::assertSame('Con evidencia del cliente',$this->auditar()['celdas'][0]['estado']);
    }

    public function testTerceroYConfirmacionPendienteSonParciales(): void
    {
        $this->agregar('reportado_tercero');
        $this->agregar('confirmado_cliente','pendiente');
        self::assertSame('Evidencia parcial',$this->auditar()['vacios'][0]['estado']);
    }

    public function testNoAplicaNoGeneraTarea(): void
    {
        $this->db->exec('UPDATE celda_matriz SET aplica=0');
        $r = $this->auditar();
        self::assertSame('No aplica',$r['celdas'][0]['estado']);
        self::assertSame([], $r['vacios']);
    }

    public function testHistoricoNoCubre(): void
    {
        $this->agregar('confirmado_cliente','historico');
        self::assertSame('Sin evidencia',$this->auditar()['celdas'][0]['estado']);
    }

    public function testNueveCeldasCubiertasDanElCierreLiteral(): void
    {
        $this->agregar('corroborado_independiente');
        for ($id=2; $id<=9; $id++) {
            $this->db->exec("INSERT INTO celda_matriz VALUES($id,'DEMO-$id','profesional',1,'alta',NULL);
                INSERT INTO cargo VALUES($id,'DEMO-$id','profesional');
                INSERT INTO afirmacion VALUES(NULL,'cargo',$id,0,'vigente','confirmado_cliente')");
        }
        $r = $this->auditar();
        self::assertCount(9,$r['celdas']);
        self::assertSame(0,$r['total_vacios']);
        self::assertSame('Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',$r['mensaje']);
    }
}
