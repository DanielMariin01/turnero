<?php

namespace Tests\Feature\Paneles;

use App\Filament\Resources\MedicoResource\Pages\ListMedicos;
use Livewire\Livewire;
use Tests\Support\PruebaTurnos;

/** Fija el comportamiento actual del panel del médico (consulta externa). */
class MedicoTest extends PruebaTurnos
{
    public function test_llamar_marca_llamado_medico_con_hora_y_usuario(): void
    {
        $consultorio = $this->crearConsultorio('consulta_externa');
        $turno = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $consultorio]);

        Livewire::test(ListMedicos::class)->callTableAction('llamar', $turno);

        $turno->refresh();
        $this->assertSame('llamado_medico', $turno->estado);
        $this->assertNotNull($turno->hora_llamado_medico);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
    }

    public function test_llamar_envia_a_facturar_al_paciente_anterior_del_mismo_consultorio(): void
    {
        $consultorio = $this->crearConsultorio('consulta_externa');
        $otroConsultorio = $this->crearConsultorio('consulta_externa', 'Consultorio 2');

        $anterior = $this->crearTurno(['estado' => 'llamado_medico', 'fk_consultorio' => $consultorio]);
        $deOtroConsultorio = $this->crearTurno(['estado' => 'llamado_medico', 'fk_consultorio' => $otroConsultorio]);
        $deUrgencias = $this->crearTurno(['estado' => 'llamado_medico', 'fk_consultorio' => $consultorio, 'motivo' => 'urgencias']);
        $nuevo = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $consultorio]);

        Livewire::test(ListMedicos::class)->callTableAction('llamar', $nuevo);

        $anterior->refresh();
        $this->assertSame('facturar', $anterior->estado);
        $this->assertSame('pendiente para facturar', $anterior->motivo);

        $this->assertSame('llamado_medico', $deOtroConsultorio->refresh()->estado);
        $this->assertSame('llamado_medico', $deUrgencias->refresh()->estado);
        $this->assertSame('llamado_medico', $nuevo->refresh()->estado);
    }

    /**
     * Hoy "Enviar a facturar" y "Cancelar" solo se muestran para turnos en llamado_medico, pero la lista
     * solo trae turnos asignados: esos dos botones no son alcanzables. Esta prueba deja constancia de ello
     * (si algún día cambia la lista o la visibilidad, hay que decidirlo a propósito).
     */
    public function test_facturar_y_cancelar_no_aparecen_para_los_turnos_de_la_lista(): void
    {
        $asignado = $this->crearTurno(['estado' => 'asignado']);
        $llamadoMedico = $this->crearTurno(['estado' => 'llamado_medico']);

        Livewire::test(ListMedicos::class)
            ->assertTableActionVisible('llamar', $asignado)
            ->assertTableActionHidden('Facturar', $asignado)
            ->assertTableActionHidden('cancelar', $asignado)
            ->assertCanNotSeeTableRecords([$llamadoMedico]);
    }

    public function test_despues_de_llamar_el_turno_sale_de_la_lista(): void
    {
        $turno = $this->crearTurno(['estado' => 'asignado']);

        Livewire::test(ListMedicos::class)
            ->callTableAction('llamar', $turno)
            ->assertCanNotSeeTableRecords([$turno]);
    }

    public function test_la_lista_solo_trae_asignados_que_no_son_de_urgencias(): void
    {
        $asignado = $this->crearTurno(['estado' => 'asignado']);
        $urgencias = $this->crearTurno(['estado' => 'asignado', 'motivo' => 'urgencias']);
        $enEspera = $this->crearTurno(['estado' => 'en_espera']);

        Livewire::test(ListMedicos::class)
            ->assertCanSeeTableRecords([$asignado])
            ->assertCanNotSeeTableRecords([$urgencias, $enEspera]);
    }
}
