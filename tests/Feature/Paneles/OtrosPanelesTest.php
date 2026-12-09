<?php

namespace Tests\Feature\Paneles;

use App\Filament\Resources\ConsultaMedicaPrepagadaResource\Pages\ListConsultaMedicaPrepagadas;
use App\Filament\Resources\ConsultorioUrgenciasResource\Pages\ListConsultorioUrgencias;
use App\Filament\Resources\OncologiaResource\Pages\ListOncologias;
use App\Filament\Resources\PedirCitaResource\Pages\ListPedirCitas;
use App\Models\AuditoriaLlamado;
use Livewire\Livewire;
use Tests\Support\PruebaTurnos;

/** Fija el comportamiento actual de oncología, pedir cita, consultorio de urgencias y consulta médica prepagada. */
class OtrosPanelesTest extends PruebaTurnos
{
    /* ───────── Oncología ───────── */

    public function test_oncologia_llamar_finalizar_y_volver_a_llamar(): void
    {
        $modulo = $this->crearModulo('oncologia');
        $turno = $this->crearTurno(['motivo' => 'oncologia']);

        Livewire::test(ListOncologias::class)->callTableAction('llamar_enespera', $turno, ['fk_modulo' => $modulo]);
        $turno->refresh();
        $this->assertSame('llamado', $turno->estado);
        $this->assertSame($modulo, (int) $turno->fk_modulo);
        $this->assertNotNull($turno->hora_llamado);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);

        Livewire::test(ListOncologias::class)->callTableAction('rellamar', $turno);
        $this->assertNotNull($turno->refresh()->llamado_en);

        Livewire::test(ListOncologias::class)->callTableAction('Finalizar', $turno);
        $turno->refresh();
        $this->assertSame('atendido', $turno->estado);
        $this->assertNotNull($turno->hora_finalizacion);
    }

    public function test_oncologia_solo_muestra_oncologia_de_hoy_en_espera_o_llamado(): void
    {
        $visible = $this->crearTurno(['motivo' => 'oncologia']);
        $llamado = $this->crearTurno(['motivo' => 'oncologia', 'estado' => 'llamado']);
        $otros = [
            $this->crearTurno(['motivo' => 'oncologia', 'estado' => 'atendido']),
            $this->crearTurno(['motivo' => 'Pedir Cita']),
            $this->crearTurno(['motivo' => 'oncologia', 'fecha' => today()->subDay()->toDateString()]),
        ];

        Livewire::test(ListOncologias::class)
            ->assertCanSeeTableRecords([$visible, $llamado])
            ->assertCanNotSeeTableRecords($otros);
    }

    public function test_oncologia_botones_por_estado(): void
    {
        $enEspera = $this->crearTurno(['motivo' => 'oncologia']);
        $llamado = $this->crearTurno(['motivo' => 'oncologia', 'estado' => 'llamado']);

        Livewire::test(ListOncologias::class)
            ->assertTableActionVisible('llamar_enespera', $enEspera)
            ->assertTableActionHidden('Finalizar', $enEspera)
            ->assertTableActionHidden('rellamar', $enEspera)
            ->assertTableActionVisible('Finalizar', $llamado)
            ->assertTableActionVisible('rellamar', $llamado)
            ->assertTableActionHidden('llamar_enespera', $llamado);
    }

    /* ───────── Pedir cita ───────── */

    public function test_pedir_cita_llamar_cancelar_y_finalizar(): void
    {
        $modulo = $this->crearModulo('oncologia');
        $a = $this->crearTurno(['motivo' => 'Pedir Cita']);
        $b = $this->crearTurno(['motivo' => 'Pedir Cita']);

        Livewire::test(ListPedirCitas::class)->callTableAction('llamar_enespera', $a, ['fk_modulo' => $modulo]);
        $this->assertSame('llamado', $a->refresh()->estado);
        $this->assertSame($modulo, (int) $a->fk_modulo);

        Livewire::test(ListPedirCitas::class)->callTableAction('Finalizar', $a);
        $this->assertSame('atendido', $a->refresh()->estado);

        Livewire::test(ListPedirCitas::class)->callTableAction('llamar_enespera', $b, ['fk_modulo' => $modulo])->assertHasNoTableActionErrors();
        Livewire::test(ListPedirCitas::class)->callTableAction('cancelar', $b->refresh(), ['observaciones' => 'no_atiende_llamado']);
        $b->refresh();
        $this->assertSame('no_atendido', $b->estado);
        $this->assertSame('no_atiende_llamado', $b->observaciones);
    }

    /* ───────── Consultorio de urgencias ───────── */

    public function test_consultorio_urgencias_llamar(): void
    {
        $consultorio = $this->crearConsultorio('urgencias');
        $turno = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado']);

        Livewire::test(ListConsultorioUrgencias::class)->callTableAction('llamar', $turno, ['fk_consultorio' => $consultorio]);

        $turno->refresh();
        $this->assertSame('llamado_medico', $turno->estado);
        $this->assertSame($consultorio, (int) $turno->fk_consultorio);
        $this->assertNotNull($turno->hora_llamado_medico);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
        $this->assertSame('llamado_medico', AuditoriaLlamado::where('fk_turno', $turno->id_turno)->value('tipo_llamado'));
    }

    public function test_consultorio_urgencias_solo_muestra_asignados_de_urgencias(): void
    {
        $visible = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado']);
        $otros = [
            $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'en_espera']),
            $this->crearTurno(['motivo' => 'consulta externa', 'estado' => 'asignado']),
        ];

        Livewire::test(ListConsultorioUrgencias::class)->assertCanSeeTableRecords([$visible])->assertCanNotSeeTableRecords($otros);
    }

    /* ───────── Consulta médica prepagada ───────── */

    private function turnoPrepagada(array $datos = [])
    {
        return $this->crearTurno(array_merge([
            'motivo' => 'urgencias', 'estado' => 'en_espera', 'estado_admisiones' => 'llamado',
            'estado_consulta_medica' => 'pendiente', 'hora_ingreso_consulta_medica' => '08:30:00', 'contrato_nit' => '37209',
        ], $datos));
    }

    public function test_prepagada_llamar_registra_el_usuario_y_el_consultorio(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $turno = $this->turnoPrepagada();

        Livewire::test(ListConsultaMedicaPrepagadas::class)->callTableAction('llamar_consulta', $turno, ['fk_consultorio_consulta' => $consultorio]);

        $turno->refresh();
        $this->assertSame('atendido', $turno->estado_consulta_medica);
        $this->assertSame($consultorio, (int) $turno->fk_consultorio_consulta);
        $this->assertNotNull($turno->llamado_en);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
        $this->assertSame('en_espera', $turno->estado);
    }

    public function test_prepagada_cierra_el_turno_si_admisiones_ya_termino(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $turno = $this->turnoPrepagada(['estado_admisiones' => 'atendido']);

        Livewire::test(ListConsultaMedicaPrepagadas::class)->callTableAction('llamar_consulta', $turno, ['fk_consultorio_consulta' => $consultorio]);

        $this->assertSame('atendido', $turno->refresh()->estado);
        $this->assertNotNull($turno->hora_finalizacion);
    }

    public function test_prepagada_cancelar(): void
    {
        $turno = $this->turnoPrepagada();

        Livewire::test(ListConsultaMedicaPrepagadas::class)->callTableAction('cancelar', $turno, ['observaciones' => 'otro']);

        $turno->refresh();
        $this->assertSame('no_atendido', $turno->estado);
        $this->assertSame('atendido', $turno->estado_consulta_medica);
    }

    public function test_prepagada_solo_muestra_contratos_prepagados(): void
    {
        $prepagada = $this->turnoPrepagada();
        $normal = $this->turnoPrepagada(['contrato_nit' => 'OTRA-EPS']);

        Livewire::test(ListConsultaMedicaPrepagadas::class)->assertCanSeeTableRecords([$prepagada])->assertCanNotSeeTableRecords([$normal]);
    }
}
