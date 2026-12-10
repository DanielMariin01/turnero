<?php

namespace Tests\Feature\Paneles;

use App\Filament\Resources\ConsultaMedicaUrgenciasResource\Pages\ListConsultaMedicaUrgencias;
use App\Filament\Resources\UrgenciasResource\Pages\ListUrgencias;
use App\Models\AuditoriaLlamado;
use Livewire\Livewire;
use Tests\Support\PruebaTurnos;

/** Fija el comportamiento actual de urgencias: admisiones + consulta médica (doble estado). */
class UrgenciasTest extends PruebaTurnos
{
    private function turnoUrgencias(array $datos = [])
    {
        return $this->crearTurno(array_merge([
            'motivo' => 'urgencias',
            'estado' => 'en_espera',
            'estado_admisiones' => 'pendiente',
            'contrato_nit' => 'NO-PREPAGADA',
            'hora_ingreso_cola' => '08:00:00',
        ], $datos));
    }

    public function test_llamar_a_admisiones(): void
    {
        $ventanilla = $this->crearModulo('urgencias', 'Ventanilla 1');
        $turno = $this->turnoUrgencias();

        Livewire::test(ListUrgencias::class)->callTableAction('llamar_admisiones', $turno, ['fk_modulo' => $ventanilla]);

        $turno->refresh();
        $this->assertSame('llamado', $turno->estado_admisiones);
        $this->assertSame($ventanilla, (int) $turno->fk_modulo);
        $this->assertNotNull($turno->hora_llamado);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
        $this->assertSame('llamado', AuditoriaLlamado::where('fk_turno', $turno->id_turno)->value('tipo_llamado'));
    }

    public function test_finalizar_admisiones_manda_a_consulta_medica_si_aun_no_esta(): void
    {
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'llamado']);

        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        Livewire::test(ListUrgencias::class)->callTableAction('finalizar_admisiones', $turno, ['fk_consultorio_consulta' => $consultorio])
            ->assertHasNoTableActionErrors();

        $turno->refresh();
        $this->assertSame($consultorio, (int) $turno->fk_consultorio_consulta);
        $this->assertSame('atendido', $turno->estado_admisiones);
        $this->assertSame('pendiente', $turno->estado_consulta_medica);
        $this->assertNotNull($turno->hora_ingreso_consulta_medica);
        $this->assertSame('en_espera', $turno->estado);
    }

    public function test_finalizar_admisiones_cierra_el_turno_si_la_consulta_ya_termino(): void
    {
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'atendido']);

        Livewire::test(ListUrgencias::class)->callTableAction('finalizar_admisiones', $turno);

        $turno->refresh();
        $this->assertSame('atendido', $turno->estado);
        $this->assertNotNull($turno->hora_finalizacion);
    }

    public function test_volver_a_llamar_en_admisiones(): void
    {
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'llamado']);

        Livewire::test(ListUrgencias::class)->callTableAction('rellamar_admisiones', $turno);

        $this->assertNotNull($turno->refresh()->llamado_en);
        $this->assertSame('rellamado', AuditoriaLlamado::where('fk_turno', $turno->id_turno)->value('tipo_llamado'));
    }

    public function test_cancelar_en_urgencias_cierra_ambos_estados(): void
    {
        $turno = $this->turnoUrgencias();

        Livewire::test(ListUrgencias::class)->callTableAction('cancelar', $turno, ['observaciones' => 'turno_doble']);

        $turno->refresh();
        $this->assertSame('no_atendido', $turno->estado);
        $this->assertSame('atendido', $turno->estado_admisiones);
    }

    public function test_llamar_a_consulta_medica_si_admisiones_aun_no_termina(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'pendiente', 'hora_ingreso_consulta_medica' => '08:30:00']);

        Livewire::test(ListConsultaMedicaUrgencias::class)->callTableAction('llamar_consulta', $turno, ['fk_consultorio_consulta' => $consultorio]);

        $turno->refresh();
        $this->assertSame('atendido', $turno->estado_consulta_medica);
        $this->assertSame($consultorio, (int) $turno->fk_consultorio_consulta);
        $this->assertNotNull($turno->llamado_en);
        $this->assertSame('en_espera', $turno->estado);
    }

    public function test_llamar_a_consulta_medica_cierra_el_turno_si_admisiones_ya_termino(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'atendido', 'estado_consulta_medica' => 'pendiente', 'hora_ingreso_consulta_medica' => '08:30:00']);

        Livewire::test(ListConsultaMedicaUrgencias::class)->callTableAction('llamar_consulta', $turno, ['fk_consultorio_consulta' => $consultorio]);

        $turno->refresh();
        $this->assertSame('atendido', $turno->estado);
        $this->assertNotNull($turno->hora_finalizacion);
    }

    public function test_cancelar_en_consulta_medica(): void
    {
        $turno = $this->turnoUrgencias(['estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'pendiente', 'hora_ingreso_consulta_medica' => '08:30:00']);

        Livewire::test(ListConsultaMedicaUrgencias::class)->callTableAction('cancelar', $turno, ['observaciones' => 'turno_doble']);

        $turno->refresh();
        $this->assertSame('no_atendido', $turno->estado);
        $this->assertSame('atendido', $turno->estado_consulta_medica);
    }

    public function test_las_colas_se_separan_por_contrato_prepagado(): void
    {
        $normal = $this->turnoUrgencias(['estado_consulta_medica' => 'pendiente', 'contrato_nit' => 'NO-PREPAGADA']);
        $prepagada = $this->turnoUrgencias(['estado_consulta_medica' => 'pendiente', 'contrato_nit' => '37209']);

        Livewire::test(ListConsultaMedicaUrgencias::class)
            ->assertCanSeeTableRecords([$normal])
            ->assertCanNotSeeTableRecords([$prepagada]);
    }
}
