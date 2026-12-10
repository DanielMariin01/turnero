<?php

namespace Tests\Feature\Paneles;

use Tests\Support\PruebaTurnos;

class VolverALlamarTest extends PruebaTurnos
{
    public function test_medico_vuelve_a_llamar_y_el_anterior_desaparece_al_llamar_a_otro(): void
    {
        $consultorio = $this->crearConsultorio('consulta_externa');
        $a = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $consultorio]);
        $b = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $consultorio, 'hora' => '09:00:00']);
        $base = '/panel/api/medico/turnos';

        $this->postJson("$base/{$a->id_turno}/llamar")->assertOk();
        $this->getJson($base)->assertJsonPath('data.0.id', $a->id_turno)->assertJsonPath('data.0.llamado', true)->assertJsonCount(2, 'data');
        $this->postJson("$base/{$a->id_turno}/volver-a-llamar")->assertOk();
        $this->assertNotNull($a->refresh()->llamado_en);

        $this->postJson("$base/{$b->id_turno}/llamar")->assertOk();
        $this->getJson($base)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b->id_turno);
        $this->assertSame('facturar', $a->refresh()->estado);
        $this->postJson("$base/{$a->id_turno}/volver-a-llamar")->assertNotFound();

        // Pasados 10 minutos sin llamar a otro, también sale de la pantalla.
        $this->travel(11)->minutes();
        $this->getJson($base)->assertJsonCount(0, 'data');
    }

    public function test_consulta_medica_vuelve_a_llamar_solo_al_ultimo_durante_diez_minutos(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $datos = ['motivo' => 'urgencias', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => '999'];
        $a = $this->crearTurno($datos + ['hora_ingreso_consulta_medica' => '08:00:00']);
        $b = $this->crearTurno($datos + ['hora_ingreso_consulta_medica' => '09:00:00']);
        $base = '/panel/api/colas/consulta-medica-urgencias/turnos';
        $llamar = fn ($t) => $this->postJson("$base/{$t->id_turno}/llamar_consulta", ['fk_consultorio_consulta' => $consultorio])->assertOk();

        $llamar($a);
        $this->getJson($base)->assertJsonPath('data.0.id', $a->id_turno)->assertJsonPath('data.0.acciones', ['volver_a_llamar']);
        $this->postJson("$base/{$a->id_turno}/volver_a_llamar")->assertOk();

        $llamar($b);
        $this->getJson($base)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b->id_turno);
        $this->postJson("$base/{$a->id_turno}/volver_a_llamar")->assertStatus(409);

        $this->travel(11)->minutes();
        $this->getJson($base)->assertJsonCount(0, 'data');
    }

    public function test_triage_vuelve_a_llamar_sin_cambiar_el_estado(): void
    {
        $consultorio = $this->crearConsultorio('urgencias');
        $a = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado', 'hora_atendido' => '08:00:00']);
        $base = '/panel/api/colas/consultorio-urgencias/turnos';

        $this->postJson("$base/{$a->id_turno}/llamar", ['fk_consultorio' => $consultorio])->assertOk();
        $this->getJson($base)->assertJsonPath('data.0.llamado', true)
            ->assertJsonPath('definicion.resumen_estados', false)
            ->assertJsonPath('definicion.mostrar_estado', false);
        $this->postJson("$base/{$a->id_turno}/volver_a_llamar")->assertOk();
        $this->assertSame('llamado_medico', $a->refresh()->estado);
    }

    public function test_todas_las_colas_se_actualizan_cada_60_segundos(): void
    {
        foreach (['urgencias', 'consulta-medica-urgencias', 'consulta-medica-prepagada', 'consultorio-urgencias', 'oncologia', 'pedir-cita'] as $panel) {
            $this->getJson("/panel/api/colas/$panel/turnos")->assertJsonPath('definicion.sondeo', 60);
        }
    }
}
