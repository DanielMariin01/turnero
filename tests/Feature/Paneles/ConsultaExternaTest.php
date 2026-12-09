<?php

namespace Tests\Feature\Paneles;

use App\Filament\Resources\ConsultaExternaResource\Pages\ListConsultaExternas;
use App\Models\AuditoriaLlamado;
use Livewire\Livewire;
use Tests\Support\PruebaTurnos;

/** Fija el comportamiento actual del panel de consulta externa. */
class ConsultaExternaTest extends PruebaTurnos
{
    public function test_llamar_un_turno_en_espera_lo_marca_llamado_con_modulo_y_usuario(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $turno = $this->crearTurno();

        Livewire::test(ListConsultaExternas::class)
            ->callTableAction('llamar_enespera', $turno, ['fk_modulo' => $modulo])
            ->assertHasNoTableActionErrors();

        $turno->refresh();
        $this->assertSame('llamado', $turno->estado);
        $this->assertSame($modulo, (int) $turno->fk_modulo);
        $this->assertNotNull($turno->hora_llamado);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
    }

    public function test_llamar_registra_la_auditoria(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $turno = $this->crearTurno();

        Livewire::test(ListConsultaExternas::class)->callTableAction('llamar_enespera', $turno, ['fk_modulo' => $modulo]);

        $fila = AuditoriaLlamado::where('fk_turno', $turno->id_turno)->get();
        $this->assertCount(1, $fila);
        $this->assertSame('llamado', $fila->first()->tipo_llamado);
        $this->assertSame($this->admin->id, (int) $fila->first()->fk_users);
        $this->assertSame('1000', $fila->first()->usuario_documento);
    }

    public function test_asignar_consultorio_pasa_de_llamado_a_asignado(): void
    {
        $consultorio = $this->crearConsultorio('consulta_externa');
        $turno = $this->crearTurno(['estado' => 'llamado']);

        Livewire::test(ListConsultaExternas::class)
            ->callTableAction('asignar_consultorio', $turno, ['fk_consultorio' => $consultorio]);

        $turno->refresh();
        $this->assertSame('asignado', $turno->estado);
        $this->assertSame($consultorio, (int) $turno->fk_consultorio);
        $this->assertNotNull($turno->hora_atendido);
    }

    public function test_volver_a_llamar_solo_actualiza_llamado_en_y_registra_rellamado(): void
    {
        $turno = $this->crearTurno(['estado' => 'llamado']);

        Livewire::test(ListConsultaExternas::class)->callTableAction('rellamar', $turno);

        $turno->refresh();
        $this->assertSame('llamado', $turno->estado);
        $this->assertNotNull($turno->llamado_en);
        $this->assertSame('rellamado', AuditoriaLlamado::where('fk_turno', $turno->id_turno)->value('tipo_llamado'));
    }

    public function test_llamar_a_facturar_desde_facturar(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $turno = $this->crearTurno(['estado' => 'facturar', 'motivo' => 'pendiente para facturar']);

        Livewire::test(ListConsultaExternas::class)->callTableAction('llamar', $turno, ['fk_modulo' => $modulo]);

        $turno->refresh();
        $this->assertSame('llamado_facturar', $turno->estado);
        $this->assertSame($modulo, (int) $turno->fk_modulo);
        $this->assertNotNull($turno->hora_llamado_facturar);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);
    }

    public function test_finalizar_desde_llamado_facturar(): void
    {
        $turno = $this->crearTurno(['estado' => 'llamado_facturar']);

        Livewire::test(ListConsultaExternas::class)->callTableAction('Finalizar', $turno);

        $turno->refresh();
        $this->assertSame('atendido', $turno->estado);
        $this->assertNotNull($turno->hora_finalizacion);
    }

    public function test_cancelar_marca_no_atendido_con_motivo(): void
    {
        $turno = $this->crearTurno(['estado' => 'llamado']);

        Livewire::test(ListConsultaExternas::class)->callTableAction('cancelar', $turno, ['observaciones' => 'turno_doble']);

        $turno->refresh();
        $this->assertSame('no_atendido', $turno->estado);
        $this->assertSame('turno_doble', $turno->observaciones);
    }

    public function test_los_botones_solo_aparecen_en_el_estado_correcto(): void
    {
        $enEspera = $this->crearTurno(['estado' => 'en_espera']);
        $llamado = $this->crearTurno(['estado' => 'llamado']);

        Livewire::test(ListConsultaExternas::class)
            ->assertTableActionVisible('llamar_enespera', $enEspera)
            ->assertTableActionHidden('asignar_consultorio', $enEspera)
            ->assertTableActionHidden('cancelar', $enEspera)
            ->assertTableActionHidden('Finalizar', $llamado)
            ->assertTableActionVisible('asignar_consultorio', $llamado)
            ->assertTableActionVisible('rellamar', $llamado)
            ->assertTableActionVisible('cancelar', $llamado);
    }

    public function test_la_lista_muestra_solo_los_turnos_de_hoy_y_estados_de_la_cola(): void
    {
        $visible = $this->crearTurno(['estado' => 'en_espera']);
        $otroMotivo = $this->crearTurno(['motivo' => 'urgencias']);
        $atendido = $this->crearTurno(['estado' => 'atendido']);
        $ayer = $this->crearTurno(['fecha' => today()->subDay()->toDateString()]);

        Livewire::test(ListConsultaExternas::class)
            ->assertCanSeeTableRecords([$visible])
            ->assertCanNotSeeTableRecords([$otroMotivo, $atendido, $ayer]);
    }
}
