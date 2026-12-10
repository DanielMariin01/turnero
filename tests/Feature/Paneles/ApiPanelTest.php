<?php

namespace Tests\Feature\Paneles;

use App\Models\AuditoriaLlamado;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Support\PruebaTurnos;

/** API del panel nuevo (consulta externa y médico): permisos, lista, acciones y conflictos de estado. */
class ApiPanelTest extends PruebaTurnos
{
    private function usuarioConRol(string $rol): User
    {
        Role::findOrCreate($rol, 'web');
        $u = User::create(['name' => "Usuario $rol", 'cedula' => (string) random_int(10000, 99999), 'password' => 'x12345678', 'activo' => true]);
        $u->assignRole($rol);

        return $u;
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/panel/api/consulta-externa/turnos')->assertStatus(401);
        $this->getJson('/panel/api/medico/turnos')->assertStatus(401);
    }

    public function test_un_usuario_sin_el_rol_recibe_403(): void
    {
        $this->actingAs($this->usuarioConRol('admisiones_urgencias'));

        $this->getJson('/panel/api/consulta-externa/turnos')->assertStatus(403);
        $this->getJson('/panel/api/medico/turnos')->assertStatus(403);
        $this->postJson('/panel/api/consulta-externa/turnos/1/finalizar')->assertStatus(403);
    }

    public function test_los_roles_de_cada_panel_coinciden_con_filament(): void
    {
        $this->actingAs($this->usuarioConRol('medico'));
        $this->withSession(['consultorio_trabajo' => $this->crearConsultorio('consulta_externa')]);
        $this->getJson('/panel/api/medico/turnos')->assertOk();
        $this->getJson('/panel/api/consulta-externa/turnos')->assertStatus(403);

        $this->actingAs($this->usuarioConRol('admisiones_consultaExterna'));
        $this->getJson('/panel/api/consulta-externa/turnos')->assertOk();
        $this->getJson('/panel/api/medico/turnos')->assertOk();
    }

    public function test_yo_devuelve_el_nombre_y_los_paneles_permitidos(): void
    {
        $this->getJson('/panel/api/yo')->assertOk()
            ->assertJsonPath('nombre', 'Admin Prueba')
            ->assertJsonPath('paneles.0.id', 'consulta-externa')
            ->assertJsonPath('paneles.1.id', 'medico');

        $this->actingAs($this->usuarioConRol('medico'));
        $r = $this->getJson('/panel/api/yo')->assertOk();
        $this->assertSame(['medico'], array_column($r->json('paneles'), 'id'));

        $this->actingAs($this->usuarioConRol('admisiones_urgencias'));
        $this->assertSame(['urgencias'], array_column($this->getJson('/panel/api/yo')->assertOk()->json('paneles'), 'id'));
    }

    public function test_lista_de_consulta_externa_con_acciones_disponibles(): void
    {
        $enEspera = $this->crearTurno(['estado' => 'en_espera']);
        $this->crearTurno(['estado' => 'atendido']);
        $this->crearTurno(['motivo' => 'urgencias']);

        $r = $this->getJson('/panel/api/consulta-externa/turnos')->assertOk();

        $r->assertJsonCount(1, 'data');
        $r->assertJsonPath('data.0.id', $enEspera->id_turno);
        $r->assertJsonPath('data.0.acciones', ['llamar-en-espera']);
        $r->assertJsonPath('data.0.paciente', 'Ana Prueba');
    }

    public function test_filtra_por_motivo(): void
    {
        $this->crearTurno(['motivo' => 'consulta externa']);
        $lab = $this->crearTurno(['motivo' => 'laboratorio']);

        $this->getJson('/panel/api/consulta-externa/turnos?motivo=laboratorio')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $lab->id_turno);
    }

    public function test_flujo_completo_de_consulta_externa_por_api(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $consultorio = $this->crearConsultorio('consulta_externa');
        $turno = $this->crearTurno();
        $base = "/panel/api/consulta-externa/turnos/{$turno->id_turno}";

        $this->postJson("$base/llamar-en-espera", ['fk_modulo' => $modulo])->assertOk()->assertJson(['estado' => 'llamado']);
        $this->postJson("$base/volver-a-llamar")->assertOk();
        $this->postJson("$base/asignar-consultorio", ['fk_consultorio' => $consultorio])->assertOk()->assertJson(['estado' => 'asignado']);

        $turno->refresh();
        $this->assertSame($modulo, (int) $turno->fk_modulo);
        $this->assertSame($consultorio, (int) $turno->fk_consultorio);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);

        $auditoria = AuditoriaLlamado::where('fk_turno', $turno->id_turno)->pluck('tipo_llamado')->all();
        $this->assertSame(['llamado', 'rellamado'], $auditoria);
    }

    public function test_llamar_a_facturar_y_finalizar_por_api(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $turno = $this->crearTurno(['estado' => 'facturar', 'motivo' => 'pendiente para facturar']);
        $base = "/panel/api/consulta-externa/turnos/{$turno->id_turno}";

        $this->postJson("$base/llamar-facturar", ['fk_modulo' => $modulo])->assertOk()->assertJson(['estado' => 'llamado_facturar']);
        $this->postJson("$base/finalizar")->assertOk()->assertJson(['estado' => 'atendido']);
        $this->assertNotNull($turno->refresh()->hora_finalizacion);
    }

    public function test_cancelar_exige_un_motivo_valido(): void
    {
        $turno = $this->crearTurno(['estado' => 'llamado']);
        $url = "/panel/api/consulta-externa/turnos/{$turno->id_turno}/cancelar";

        $this->postJson($url, ['observaciones' => 'inventado'])->assertStatus(422);
        $this->postJson($url, [])->assertStatus(422);
        $this->postJson($url, ['observaciones' => 'turno_doble'])->assertOk();

        $turno->refresh();
        $this->assertSame('no_atendido', $turno->estado);
        $this->assertSame('turno_doble', $turno->observaciones);
    }

    public function test_una_accion_fuera_de_su_estado_da_409_y_no_cambia_nada(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $turno = $this->crearTurno(['estado' => 'en_espera']);

        $this->postJson("/panel/api/consulta-externa/turnos/{$turno->id_turno}/finalizar")->assertStatus(409);
        $this->postJson("/panel/api/consulta-externa/turnos/{$turno->id_turno}/asignar-consultorio", ['fk_consultorio' => 1])->assertStatus(409);
        $this->assertSame('en_espera', $turno->refresh()->estado);

        // Llamarlo dos veces: la segunda ya no es válida.
        $this->postJson("/panel/api/consulta-externa/turnos/{$turno->id_turno}/llamar-en-espera", ['fk_modulo' => $modulo])->assertOk();
        $this->postJson("/panel/api/consulta-externa/turnos/{$turno->id_turno}/llamar-en-espera", ['fk_modulo' => $modulo])->assertStatus(409);
    }

    public function test_el_modulo_debe_ser_de_consulta_externa(): void
    {
        $deUrgencias = $this->crearModulo('urgencias', 'Ventanilla urgencias');
        $turno = $this->crearTurno();

        $this->postJson("/panel/api/consulta-externa/turnos/{$turno->id_turno}/llamar-en-espera", ['fk_modulo' => $deUrgencias])->assertStatus(422);
        $this->assertSame('en_espera', $turno->refresh()->estado);
    }

    public function test_no_se_puede_actuar_sobre_turnos_que_el_panel_no_muestra(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $urgencias = $this->crearTurno(['motivo' => 'urgencias']);
        $deAyer = $this->crearTurno(['fecha' => today()->subDay()->toDateString()]);

        $this->postJson("/panel/api/consulta-externa/turnos/{$urgencias->id_turno}/llamar-en-espera", ['fk_modulo' => $modulo])->assertStatus(404);
        $this->postJson("/panel/api/consulta-externa/turnos/{$deAyer->id_turno}/llamar-en-espera", ['fk_modulo' => $modulo])->assertStatus(404);
        $this->postJson('/panel/api/consulta-externa/turnos/1/inventada')->assertStatus(404);
    }

    public function test_medico_llama_y_el_anterior_pasa_a_facturar(): void
    {
        $consultorio = $this->crearConsultorio('consulta_externa');
        $anterior = $this->crearTurno(['estado' => 'llamado_medico', 'fk_consultorio' => $consultorio]);
        $nuevo = $this->crearTurno(['estado' => 'asignado', 'fk_consultorio' => $consultorio]);

        $this->getJson('/panel/api/medico/turnos')->assertJsonCount(2, 'data')->assertJsonPath('data.0.llamado', true)->assertJsonPath('data.1.id', $nuevo->id_turno);
        $this->postJson("/panel/api/medico/turnos/{$nuevo->id_turno}/llamar")->assertOk()->assertJson(['estado' => 'llamado_medico']);

        $this->assertSame('facturar', $anterior->refresh()->estado);
        $this->assertSame('pendiente para facturar', $anterior->motivo);
        $this->assertSame('llamado_medico', AuditoriaLlamado::where('fk_turno', $nuevo->id_turno)->value('tipo_llamado'));
    }

    public function test_medico_no_puede_llamar_a_un_turno_que_no_esta_asignado(): void
    {
        $turno = $this->crearTurno(['estado' => 'en_espera']);

        $this->postJson("/panel/api/medico/turnos/{$turno->id_turno}/llamar")->assertStatus(404);
    }

    public function test_el_medico_no_tiene_rutas_de_facturar_ni_cancelar(): void
    {
        $turno = $this->crearTurno(['estado' => 'asignado']);

        // 404 o 405 (la ruta comodín de la web hace que responda 405): lo importante es que no se ejecuta.
        $this->assertContains($this->postJson("/panel/api/medico/turnos/{$turno->id_turno}/facturar")->getStatusCode(), [404, 405]);
        $this->assertContains($this->postJson("/panel/api/medico/turnos/{$turno->id_turno}/cancelar")->getStatusCode(), [404, 405]);
        $this->assertSame('asignado', $turno->refresh()->estado);
    }
}
