<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/repositorios/FuenteRepositorio.php';
require_once __DIR__.'/../app/servicios/ValidadorEstadoEvidencia.php';
require_once __DIR__.'/../app/servicios/Verificador.php';

final class ProcedenciaTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec('CREATE TABLE fuente(id INTEGER PRIMARY KEY, fuente_origen_id INTEGER)');
        $this->db->exec('INSERT INTO fuente VALUES (1,NULL),(2,1),(3,2),(4,1),(5,NULL),(6,7),(7,6)');
    }

    public function testRepublicacionesEnCadenaNoSonDosOrigenesIndependientes(): void
    {
        $repo = new FuenteRepositorio($this->db);
        $validar = new ValidadorEstadoEvidencia();
        $fuente = ['origen_id' => $repo->origenOriginal('3')];
        self::assertSame('1', $fuente['origen_id']);
        $probar = fn(string $id) => $validar->validar('corroborado_independiente', 'pendiente',
            $fuente, [['origen_id' => $repo->origenOriginal($id)]]);
        self::assertArrayHasKey('estado_evidencia', $probar('4'));
        self::assertSame([], $probar('5'));
        self::assertNull($repo->origenOriginal('6'));
        self::assertArrayHasKey('estado_evidencia', $probar('6'));
    }

    public function testConfirmacionDistingueLaFuenteOficialSimuladaDeUnTercero(): void
    {
        $v = new ValidadorEstadoEvidencia();
        $fuente = ['es_simulada'=>1, 'es_oficial_cliente'=>0, 'tipo_origen'=>'oficial_cliente'];
        self::assertSame([], $v->validar('confirmado_cliente', 'vigente', $fuente, []));
        $fuente['tipo_origen'] = 'tercero';
        self::assertArrayHasKey('estado_evidencia', $v->validar('confirmado_cliente', 'vigente', $fuente, []));
    }

    public function testPersonaYVinculoExigenMarcaFicticiaPresenteEnFuenteSimulada(): void
    {
        $v = new Verificador($this->db);
        $p = ['sujeto_tipo'=>'persona','sujeto'=>'DEMO Prueba','atributo'=>'experiencia'];
        self::assertNull($v->validarPersonaDemo($p, true, 'Perfil DEMO Prueba'));
        self::assertNotNull($v->validarPersonaDemo($p, false, 'Perfil DEMO Prueba'));
        self::assertNotNull($v->validarPersonaDemo($p, true, 'Perfil sin nombre'));
        $vinculo = ['sujeto_tipo'=>'cargo','atributo'=>'vinculo','valor'=>'Sin marcador'];
        self::assertNotNull($v->validarPersonaDemo($vinculo, true, 'Sin marcador'));
        $vinculo['valor'] = 'Persona Demo Uno';
        self::assertNull($v->validarPersonaDemo($vinculo, true, 'Persona Demo Uno'));
    }

    public function testVr7SoloBloqueaAltasAlRepetirTextoProcesadoDeLaMismaFuente(): void
    {
        $this->db->exec('CREATE TABLE extraccion(fuente_id INTEGER, estado TEXT, texto_procesado TEXT)');
        $this->db->exec("INSERT INTO extraccion VALUES (1,'procesada','Texto original'),(2,'fallida','Texto original')");
        $v = new Verificador($this->db);
        self::assertTrue($v->vr7TextoProcesado(1, "Texto\n original"));
        self::assertFalse($v->vr7TextoProcesado(1, 'Texto corregido'));
        self::assertFalse($v->vr7TextoProcesado(2, 'Texto original'));
    }
}
