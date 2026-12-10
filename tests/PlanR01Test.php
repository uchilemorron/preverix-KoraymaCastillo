<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../app/servicios/ValidadorPlanR01.php';

final class PlanR01Test extends TestCase
{
    private array $plan;

    protected function setUp(): void
    {
        $this->plan = json_decode(file_get_contents(__DIR__.'/../docs/plan-r01-copilot.json'),true,32,JSON_THROW_ON_ERROR);
    }

    private function validar(): array
    {
        return ValidadorPlanR01::validar(json_encode($this->plan,JSON_THROW_ON_ERROR),
            static fn($ref) => $ref==='AF-3' ? ['estado_evidencia'=>'confirmado_cliente',
                'estado_vigencia'=>'pendiente','simulado'=>false,'canal_oficial'=>true] : null,
            static fn($url) => $url===ValidadorPlanR01::CANAL ? ['simulado'=>false] : null);
    }

    public function testAceptaPlanValidoDeSeisHitos(): void
    {
        self::assertCount(6,$this->validar()['plan_r01']);
    }

    public function testRechazaPasoSinCita(): void
    {
        $this->plan['plan_r01'][0]['afirmaciones_citadas']=[];
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('citas');
        $this->validar();
    }

    public function testRechazaPertinenciaUsadaComoConfianza(): void
    {
        $this->plan['plan_r01'][0]['confianza']='alta';
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('confianza');
        $this->validar();
    }

    public function testVigenciaPendienteExigeVerificacion(): void
    {
        $this->plan['plan_r01'][0]['es_verificacion']=false;
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('verificación');
        $this->validar();
    }

    public function testRechazaCanalPersonalEnAccion(): void
    {
        $this->plan['plan_r01'][0]['accion']='Registro por WhatsApp personal';
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('canal oficial');
        $this->validar();
    }
}
