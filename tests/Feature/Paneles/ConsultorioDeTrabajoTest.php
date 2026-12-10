<?php

namespace Tests\Feature\Paneles;

use App\Filament\Pages\Auth\LoginDocumento;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Support\PruebaTurnos;

class ConsultorioDeTrabajoTest extends PruebaTurnos
{
    private function entrarComo(string ...$roles): User
    {
        $usuario = User::create(['name' => 'Medico', 'cedula' => '2000', 'password' => 'secreto123', 'activo' => true]);
        foreach ($roles as $rol) {
            Role::findOrCreate($rol, 'web');
            $usuario->assignRole($rol);
        }
        $this->actingAs($usuario);

        return $usuario;
    }

    public function test_el_medico_debe_elegir_y_solo_ve_los_consultorios_de_su_area(): void
    {
        $propio = $this->crearConsultorio('consulta_externa', 'Consultorio 1');
        $ajeno = $this->crearConsultorio('urgencias', 'Triage');
        $this->entrarComo('medico');

        $this->getJson('/panel/api/yo')->assertOk()
            ->assertJsonPath('consultorio.requiere', true)
            ->assertJsonPath('consultorio.actual', null)
            ->assertJsonCount(1, 'consultorio.grupos')
            ->assertJsonPath('consultorio.grupos.0.consultorios.0.id', $propio);
        $this->getJson('/panel/api/medico/turnos')->assertStatus(409);
        $this->postJson('/panel/api/consultorio', ['id' => $ajeno])->assertStatus(422);
        $this->postJson('/panel/api/consultorio', ['id' => $propio])->assertOk()
            ->assertJsonPath('consultorio.actual.id', $propio)
            ->assertJsonPath('consultorio.inicio', 'medico');
    }

    public function test_el_medico_solo_ve_y_llama_los_pacientes_de_su_consultorio(): void
    {
        $uno = $this->crearConsultorio('consulta_externa', 'Consultorio 1');
        $dos = $this->crearConsultorio('consulta_externa', 'Consultorio 2');
        $mio = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $uno]);
        $otro = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $dos]);
        $this->entrarComo('medico');
        $this->postJson('/panel/api/consultorio', ['id' => $uno])->assertOk();

        // El filtro de la URL no permite mirar otro consultorio.
        $this->getJson("/panel/api/medico/turnos?fk_consultorio={$dos}")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mio->id_turno)
            ->assertJsonCount(0, 'consultorios');
        $this->postJson("/panel/api/medico/turnos/{$otro->id_turno}/llamar")->assertNotFound();
        $this->postJson("/panel/api/medico/turnos/{$mio->id_turno}/llamar")->assertOk();
    }

    public function test_en_urgencias_llama_desde_el_consultorio_elegido_sin_preguntarlo(): void
    {
        $consultorio = $this->crearConsultorio('urgencias', 'Triage 2');
        $turno = $this->crearTurno(['estado' => 'asignado', 'motivo' => 'urgencias', 'hora_atendido' => '08:00:00']);
        $this->entrarComo('medico_urgencias');

        $this->getJson('/panel/api/colas/consultorio-urgencias/turnos')->assertStatus(409);
        $this->postJson('/panel/api/consultorio', ['id' => $consultorio])->assertOk();

        $this->getJson('/panel/api/colas/consultorio-urgencias/turnos')->assertOk()
            ->assertJsonPath('definicion.acciones.llamar.campo', null);
        $this->postJson("/panel/api/colas/consultorio-urgencias/turnos/{$turno->id_turno}/llamar")->assertOk();
        $this->assertSame($consultorio, (int) $turno->refresh()->fk_consultorio);
    }

    public function test_con_varias_areas_el_menu_muestra_la_del_consultorio_elegido(): void
    {
        $this->crearConsultorio('urgencias', 'Triage');
        $consulta = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 6');
        $this->entrarComo('medico_urgencias', 'medico_consulta_urgencias');

        $respuesta = $this->postJson('/panel/api/consultorio', ['id' => $consulta])->assertOk();

        $this->assertSame(['consulta-medica-urgencias'], array_column($respuesta->json('paneles'), 'id'));
    }

    public function test_el_administrador_no_elige_consultorio(): void
    {
        $this->getJson('/panel/api/yo')->assertOk()->assertJsonPath('consultorio.requiere', false);
        $this->getJson('/panel/api/medico/turnos')->assertOk();
        $this->postJson('/panel/api/consultorio', ['id' => 1])->assertForbidden();
    }

    public function test_al_ingresar_con_documento_el_medico_va_al_panel_nuevo(): void
    {
        $this->entrarComo('medico');
        auth()->logout();

        Livewire::test(LoginDocumento::class)
            ->set('data.cedula', '2000')
            ->call('authenticate')
            ->assertRedirect('/panel');
    }
}
