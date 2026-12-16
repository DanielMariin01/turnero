<?php

namespace Tests\Feature\Paneles;

use App\Models\Turno;
use App\Services\ClinicaIntegrationService;
use Illuminate\Support\Facades\DB;
use Tests\Support\PruebaTurnos;

/**
 * Espera entre turnos de urgencias del mismo paciente y contrato.
 * La clínica (SQL Server) va simulada: no se conecta. La base es SQLite en memoria.
 */
class TurnoDuplicadoTest extends PruebaTurnos
{
    private const DOC = '1234567';

    /** Simula la clínica: crea solo el turno local, igual que el servicio real. */
    private function simularClinica(int $vecesEsperadas): void
    {
        $this->mock(ClinicaIntegrationService::class, function ($m) use ($vecesEsperadas) {
            $m->shouldReceive('crearTurnoUrgencias')->times($vecesEsperadas)->andReturnUsing(function ($datos) {
                $paciente = DB::table('paciente')->where('numero_documento', $datos['numero_documento'])->value('id_paciente')
                    ?? DB::table('paciente')->insertGetId(['nombre' => 'Ana', 'apellido' => 'Prueba', 'tipo_documento' => 'CC', 'numero_documento' => $datos['numero_documento']]);

                return Turno::create([
                    'fk_paciente' => $paciente,
                    'numero_turno' => 'U-' . random_int(1, 999),
                    'hora' => now()->toTimeString(),
                    'fecha' => today()->toDateString(),
                    'estado' => 'asignado',
                    'motivo' => 'urgencias',
                    'contrato_nit' => $datos['contrato_nit'],
                    'ingreso_consecutivo' => 77,
                ]);
            });
        });
    }

    private function pedirTurno(string $nit = 'EPS-001')
    {
        return $this->postJson('/api/turno/urgencias', [
            'nombre' => 'ANA',
            'apellido' => 'PRUEBA',
            'tipo_documento' => 'CC',
            'numero_documento' => self::DOC,
            'fecha_nacimiento' => '1980-01-01',
            'sexo' => 'F',
            'contrato_nit' => $nit,
            'contrato_nombre' => 'EPS DE PRUEBA',
            'prioridad_especial' => false,
        ]);
    }

    public function test_el_primer_turno_se_crea(): void
    {
        $this->simularClinica(1);

        $this->pedirTurno()->assertStatus(201);
    }

    public function test_un_segundo_turno_con_el_mismo_contrato_dentro_de_10_minutos_se_bloquea(): void
    {
        $this->simularClinica(1);

        $primero = $this->pedirTurno()->assertStatus(201)->json('turno');
        $respuesta = $this->pedirTurno()->assertStatus(409);

        $respuesta->assertJsonPath('turno_existente.numero_turno', $primero['numero_turno']);
        $respuesta->assertJsonPath('turno_existente.ingreso_consecutivo', 77);
        $restante = $respuesta->json('turno_existente.restante_segundos');
        $this->assertGreaterThan(0, $restante);
        $this->assertLessThanOrEqual(600, $restante);
        $this->assertSame(1, Turno::count());
    }

    public function test_con_otro_contrato_si_se_puede_crear(): void
    {
        $this->simularClinica(2);

        $this->pedirTurno('EPS-001')->assertStatus(201);
        $this->pedirTurno('EPS-002')->assertStatus(201);
        $this->assertSame(2, Turno::count());
    }

    public function test_pasados_10_minutos_se_puede_crear_otro(): void
    {
        $this->simularClinica(2);

        $turno = Turno::find($this->pedirTurno()->assertStatus(201)->json('turno.id_turno'));
        $turno->update(['hora' => now()->subMinutes(11)->toTimeString(), 'fecha' => now()->subMinutes(11)->toDateString()]);

        $this->pedirTurno()->assertStatus(201);
    }

    public function test_el_contador_refleja_el_tiempo_que_falta(): void
    {
        $this->simularClinica(1);

        $turno = Turno::find($this->pedirTurno()->assertStatus(201)->json('turno.id_turno'));
        $turno->update(['hora' => now()->subMinutes(7)->toTimeString(), 'fecha' => now()->subMinutes(7)->toDateString()]);

        $restante = $this->pedirTurno()->assertStatus(409)->json('turno_existente.restante_segundos');
        $this->assertGreaterThan(160, $restante);
        $this->assertLessThanOrEqual(180, $restante);
    }

    public function test_un_turno_atendido_o_cancelado_no_bloquea(): void
    {
        foreach (['atendido', 'no_atendido'] as $estado) {
            $this->simularClinica(2);

            $turno = Turno::find($this->pedirTurno()->assertStatus(201)->json('turno.id_turno'));
            $turno->update(['estado' => $estado]);

            $this->pedirTurno()->assertStatus(201);

            Turno::query()->delete();
            \Mockery::close();
        }
    }

    public function test_un_turno_de_otro_documento_no_bloquea(): void
    {
        $this->simularClinica(2);

        $this->pedirTurno()->assertStatus(201);
        $this->postJson('/api/turno/urgencias', [
            'nombre' => 'LUIS', 'apellido' => 'OTRO', 'tipo_documento' => 'CC', 'numero_documento' => '7654321',
            'fecha_nacimiento' => '1980-01-01', 'sexo' => 'M', 'contrato_nit' => 'EPS-001',
            'contrato_nombre' => 'EPS DE PRUEBA', 'prioridad_especial' => false,
        ])->assertStatus(201);
    }

    public function test_la_espera_se_puede_cambiar_por_configuracion(): void
    {
        config(['turnos.espera_nuevo_turno_minutos' => 0]);
        $this->simularClinica(2);

        $this->pedirTurno()->assertStatus(201);
        $this->pedirTurno()->assertStatus(201);
    }
}
