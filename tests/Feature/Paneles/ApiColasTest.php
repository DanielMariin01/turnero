<?php

namespace Tests\Feature\Paneles;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Support\PruebaTurnos;

/** API genérica de colas (/panel/api/colas/{panel}): permisos, lista, acciones, conflictos y validación. */
class ApiColasTest extends PruebaTurnos
{
    private function usuarioConRol(string $rol): User
    {
        Role::findOrCreate($rol, 'web');
        $u = User::create(['name' => "Usuario $rol", 'cedula' => (string) random_int(10000, 99999), 'password' => 'x12345678', 'activo' => true]);
        $u->assignRole($rol);

        return $u;
    }

    public function test_panel_inexistente_404_y_sin_sesion_401(): void
    {
        $this->getJson('/panel/api/colas/inventado/turnos')->assertStatus(404);

        $this->app['auth']->forgetGuards();
        $this->getJson('/panel/api/colas/oncologia/turnos')->assertStatus(401);
    }

    public function test_cada_panel_exige_su_rol(): void
    {
        $roles = [
            'urgencias' => 'admisiones_urgencias', 'consulta-medica-urgencias' => 'medico_consulta_urgencias',
            'consulta-medica-prepagada' => 'medico_consulta_prepagada', 'consultorio-urgencias' => 'medico_urgencias',
            'oncologia' => 'Quimioterapia', 'pedir-cita' => 'admisiones_oncologia',
        ];

        // Los paneles médicos piden además haber elegido un consultorio de su área.
        $consultorios = [
            'consultorio-urgencias' => $this->crearConsultorio('urgencias'),
            'consulta-medica-urgencias' => $this->crearConsultorio('consulta_medica_urgencias'),
        ];
        $consultorios['consulta-medica-prepagada'] = $consultorios['consulta-medica-urgencias'];

        foreach ($roles as $panel => $rol) {
            $this->actingAs($this->usuarioConRol($rol));
            $this->withSession(['consultorio_trabajo' => $consultorios[$panel] ?? null]);
            $this->getJson("/panel/api/colas/$panel/turnos")->assertOk();
            foreach (array_diff_key($roles, [$panel => 1]) as $otro => $_) {
                $this->getJson("/panel/api/colas/$otro/turnos")->assertStatus(403);
            }
        }
    }

    public function test_yo_lista_los_paneles_nuevos_del_admin(): void
    {
        $ids = array_column($this->getJson('/panel/api/yo')->json('paneles'), 'id');
        foreach (['urgencias', 'consulta-medica-urgencias', 'consulta-medica-prepagada', 'consultorio-urgencias', 'oncologia', 'pedir-cita'] as $panel) {
            $this->assertContains($panel, $ids);
        }
    }

    public function test_solo_algunos_paneles_ocultan_el_numero_de_turno(): void
    {
        $esperado = ['urgencias' => true, 'consulta-medica-urgencias' => false, 'consulta-medica-prepagada' => false,
            'consultorio-urgencias' => true, 'oncologia' => false, 'pedir-cita' => true];

        foreach ($esperado as $panel => $mostrar) {
            $this->assertSame($mostrar, $this->getJson("/panel/api/colas/$panel/turnos")->json('definicion.mostrar_turno'), $panel);
        }
    }

    public function test_consulta_medica_urgencias_oculta_el_estado(): void
    {
        $this->assertFalse($this->getJson('/panel/api/colas/consulta-medica-urgencias/turnos')->json('definicion.mostrar_estado'));
        $this->assertFalse($this->getJson('/panel/api/colas/consulta-medica-prepagada/turnos')->json('definicion.mostrar_estado'));
    }

    public function test_oncologia_lista_y_llama(): void
    {
        $modulo = $this->crearModulo('oncologia');
        $turno = $this->crearTurno(['motivo' => 'oncologia']);

        $r = $this->getJson('/panel/api/colas/oncologia/turnos')->assertOk();
        $this->assertSame([$turno->id_turno], array_column($r->json('data'), 'id'));
        $this->assertSame(['llamar_enespera'], $r->json('data.0.acciones'));
        $this->assertSame([$modulo], array_column($r->json('definicion.acciones.llamar_enespera.campo.opciones'), 'id'));

        $this->postJson("/panel/api/colas/oncologia/turnos/{$turno->id_turno}/llamar_enespera", [])->assertStatus(422);
        $this->postJson("/panel/api/colas/oncologia/turnos/{$turno->id_turno}/llamar_enespera", ['fk_modulo' => $modulo])->assertOk()->assertJsonPath('estado', 'llamado');
        $this->assertSame($this->admin->id, (int) $turno->refresh()->fk_users_llamado);

        // Ya no está en espera: no se puede llamar otra vez.
        $this->postJson("/panel/api/colas/oncologia/turnos/{$turno->id_turno}/llamar_enespera", ['fk_modulo' => $modulo])->assertStatus(409);
        $this->postJson("/panel/api/colas/oncologia/turnos/{$turno->id_turno}/Finalizar")->assertOk();
        $this->assertSame('atendido', $turno->refresh()->estado);
    }

    public function test_no_se_puede_actuar_sobre_turnos_de_otro_panel(): void
    {
        $modulo = $this->crearModulo('oncologia');
        $ajeno = $this->crearTurno(['motivo' => 'Pedir Cita']);

        $this->postJson("/panel/api/colas/oncologia/turnos/{$ajeno->id_turno}/llamar_enespera", ['fk_modulo' => $modulo])->assertStatus(404);
        $this->postJson("/panel/api/colas/oncologia/turnos/{$ajeno->id_turno}/inventada")->assertStatus(404);
    }

    public function test_pedir_cita_cancelar_valida_el_motivo(): void
    {
        $turno = $this->crearTurno(['motivo' => 'Pedir Cita', 'estado' => 'llamado']);
        $url = "/panel/api/colas/pedir-cita/turnos/{$turno->id_turno}/cancelar";

        $this->postJson($url, ['observaciones' => 'motivo_falso'])->assertStatus(422);
        $this->postJson($url, ['observaciones' => 'turno_doble'])->assertOk();
        $this->assertSame('no_atendido', $turno->refresh()->estado);
    }

    public function test_urgencias_admisiones_flujo_completo(): void
    {
        $modulo = $this->crearModulo('urgencias');
        $turno = $this->crearTurno(['motivo' => 'urgencias', 'estado_admisiones' => 'pendiente']);
        $base = "/panel/api/colas/urgencias/turnos/{$turno->id_turno}";

        $r = $this->getJson('/panel/api/colas/urgencias/turnos')->assertOk();
        $this->assertSame(['llamar_admisiones', 'cancelar'], $r->json('data.0.acciones'));

        $this->postJson("$base/llamar_admisiones", ['fk_modulo' => $modulo])->assertOk()->assertJsonPath('estado', 'llamado');
        // Sin consultorio no se puede enviar a consulta médica de urgencias.
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $this->postJson("$base/finalizar_admisiones")->assertStatus(409);
        $this->postJson("$base/dirigir_consultorio")->assertStatus(422);
        $this->postJson("$base/dirigir_consultorio", ['fk_consultorio_consulta' => $consultorio])->assertOk();

        $turno->refresh();
        $this->assertSame($consultorio, (int) $turno->fk_consultorio_consulta);
        $this->assertSame('atendido', $turno->estado_admisiones);
        $this->assertSame('pendiente', $turno->estado_consulta_medica);
    }

    public function test_prepagada_pasa_a_consulta_sin_consultorio(): void
    {
        $turno = $this->crearTurno(['motivo' => 'urgencias', 'estado_admisiones' => 'llamado', 'contrato_nit' => 'PARTICULARES']);

        $r = $this->getJson('/panel/api/colas/urgencias/turnos')->assertOk();
        $this->assertContains('finalizar_admisiones', $r->json('data.0.acciones'));
        $this->assertNotContains('dirigir_consultorio', $r->json('data.0.acciones'));
        $this->postJson("/panel/api/colas/urgencias/turnos/{$turno->id_turno}/finalizar_admisiones")->assertOk();
        $this->assertNull($turno->refresh()->fk_consultorio_consulta);
    }

    public function test_mientras_se_normaliza_el_medico_ve_toda_la_cola(): void
    {
        $uno = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 1');
        $dos = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 2');
        $datos = ['motivo' => 'urgencias', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => '999'];
        $this->crearTurno($datos + ['hora_ingreso_consulta_medica' => '08:00:00']);
        $otro = $this->crearTurno($datos + ['hora_ingreso_consulta_medica' => '09:00:00', 'fk_consultorio_consulta' => $dos]);

        $this->actingAs($this->usuarioConRol('medico_consulta_urgencias'));
        $this->withSession(['consultorio_trabajo' => $uno]);
        $base = '/panel/api/colas/consulta-medica-urgencias/turnos';

        $r = $this->getJson($base)->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame([null, 'Dirigido a Consultorio 2'], array_column($r->json('data'), 'consultorio'));
        // Quien llama se queda con el paciente: pasa al consultorio del médico.
        $this->postJson("$base/{$otro->id_turno}/llamar_consulta")->assertOk();
        $this->assertSame($uno, (int) $otro->refresh()->fk_consultorio_consulta);
    }

    public function test_el_medico_de_consulta_urgencias_solo_ve_los_dirigidos_a_su_consultorio(): void
    {
        config(['turnos.solo_mi_consultorio' => true]);
        $uno = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 1');
        $dos = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 2');
        $datos = ['motivo' => 'urgencias', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => '999', 'hora_ingreso_consulta_medica' => '08:00:00'];
        $mio = $this->crearTurno($datos + ['fk_consultorio_consulta' => $uno]);
        $otro = $this->crearTurno($datos + ['fk_consultorio_consulta' => $dos]);
        $this->crearTurno($datos);

        $this->actingAs($this->usuarioConRol('medico_consulta_urgencias'));
        $this->withSession(['consultorio_trabajo' => $uno]);
        $base = '/panel/api/colas/consulta-medica-urgencias/turnos';

        $this->assertSame([$mio->id_turno], array_column($this->getJson($base)->json('data'), 'id'));
        $this->postJson("$base/{$otro->id_turno}/llamar_consulta")->assertNotFound();
        $this->postJson("$base/{$mio->id_turno}/cancelar", ['observaciones' => 'turno_doble'])->assertOk();
        // Cancelado sin llamado: no queda consultorio que la televisión pueda anunciar.
        $this->assertNull($mio->refresh()->fk_consultorio_consulta);
    }

    public function test_solo_ver_mi_consultorio_es_opcional_y_el_admin_ve_todo(): void
    {
        $uno = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 1');
        $dos = $this->crearConsultorio('consulta_medica_urgencias', 'Consultorio 2');
        $datos = ['motivo' => 'urgencias', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => '999', 'hora_ingreso_consulta_medica' => '08:00:00'];
        $mio = $this->crearTurno($datos + ['fk_consultorio_consulta' => $uno]);
        $this->crearTurno($datos + ['fk_consultorio_consulta' => $dos]);
        $base = '/panel/api/colas/consulta-medica-urgencias/turnos';

        $this->actingAs($this->usuarioConRol('medico_consulta_urgencias'));
        $this->withSession(['consultorio_trabajo' => $uno]);

        // Apagado (por defecto): ve toda la cola y sabe cuál consultorio eligió.
        $r = $this->getJson($base)->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame('Consultorio 1', $r->json('definicion.mi_consultorio.nombre'));
        // Encendido: solo los dirigidos a su consultorio.
        $this->assertSame([$mio->id_turno], array_column($this->getJson("$base?solo_mio=1")->json('data'), 'id'));

        // El administrador no tiene consultorio: ve todo y no recibe el interruptor.
        $this->actingAs($this->usuarioConRol('admin'));
        $r = $this->getJson("$base?solo_mio=1")->assertOk()->assertJsonCount(2, 'data');
        $this->assertNull($r->json('definicion.mi_consultorio'));
    }

    public function test_consulta_medica_prepagada_llama_con_consultorio(): void
    {
        $consultorio = $this->crearConsultorio('consulta_medica_urgencias');
        $turno = $this->crearTurno([
            'motivo' => 'urgencias', 'estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'pendiente',
            'hora_ingreso_consulta_medica' => '08:30:00', 'contrato_nit' => '37209',
        ]);

        $this->postJson("/panel/api/colas/consulta-medica-prepagada/turnos/{$turno->id_turno}/llamar_consulta", ['fk_consultorio_consulta' => $consultorio])->assertOk();
        $turno->refresh();
        $this->assertSame('atendido', $turno->estado_consulta_medica);
        $this->assertSame($this->admin->id, (int) $turno->fk_users_llamado);

        // El mismo turno no aparece en la cola de urgencias (contrato prepagado).
        $this->postJson("/panel/api/colas/consulta-medica-urgencias/turnos/{$turno->id_turno}/cancelar", ['observaciones' => 'otro'])->assertStatus(404);
    }

    public function test_consultorio_triage_pone_primero_a_los_de_prioridad(): void
    {
        $normal = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado', 'prioridad_especial' => false, 'hora_atendido' => '08:00:00']);
        $sinDato = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado', 'hora_atendido' => '08:05:00']);
        $prioritario = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado', 'prioridad_especial' => true, 'hora_atendido' => '09:00:00']);

        $r = $this->getJson('/panel/api/colas/consultorio-urgencias/turnos')->assertOk();

        $this->assertSame([$prioritario->id_turno, $normal->id_turno, $sinDato->id_turno], array_column($r->json('data'), 'id'));
        $this->assertSame([true, false, false], array_column($r->json('data'), 'prioridad_especial'));
        // Los demás paneles no usan este campo.
        $this->assertNull($this->getJson('/panel/api/colas/oncologia/turnos')->json('data.0.prioridad_especial'));
    }

    public function test_consulta_medica_pone_primero_triage_1_y_2(): void
    {
        $base = ['motivo' => 'urgencias', 'estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => 'OTRA-EPS'];
        $t3 = $this->crearTurno($base + ['nivel_triage' => '3', 'hora_ingreso_consulta_medica' => '07:00:00']);
        $t2 = $this->crearTurno($base + ['nivel_triage' => '2', 'hora_ingreso_consulta_medica' => '09:00:00']);
        $t1 = $this->crearTurno($base + ['nivel_triage' => '1', 'hora_ingreso_consulta_medica' => '10:00:00']);
        $sin = $this->crearTurno($base + ['hora_ingreso_consulta_medica' => '06:00:00']);

        $r = $this->getJson('/panel/api/colas/consulta-medica-urgencias/turnos')->assertOk();

        $this->assertSame([$t1->id_turno, $t2->id_turno, $sin->id_turno, $t3->id_turno], array_column($r->json('data'), 'id'));
        $this->assertSame([true, true, false, false], array_column($r->json('data'), 'prioridad_especial'));
    }

    public function test_prepagada_tambien_prioriza_triage_1_y_2(): void
    {
        $base = ['motivo' => 'urgencias', 'estado_admisiones' => 'llamado', 'estado_consulta_medica' => 'pendiente', 'contrato_nit' => '37209'];
        $normal = $this->crearTurno($base + ['nivel_triage' => '4', 'hora_ingreso_consulta_medica' => '07:00:00']);
        $urgente = $this->crearTurno($base + ['nivel_triage' => '2', 'hora_ingreso_consulta_medica' => '11:00:00']);

        $r = $this->getJson('/panel/api/colas/consulta-medica-prepagada/turnos')->assertOk();

        $this->assertSame([$urgente->id_turno, $normal->id_turno], array_column($r->json('data'), 'id'));
    }

    public function test_consultorio_urgencias_llama_y_rechaza_consultorio_de_otra_area(): void
    {
        $bueno = $this->crearConsultorio('urgencias');
        $malo = $this->crearConsultorio('consulta_externa');
        $turno = $this->crearTurno(['motivo' => 'urgencias', 'estado' => 'asignado']);
        $url = "/panel/api/colas/consultorio-urgencias/turnos/{$turno->id_turno}/llamar";

        $this->postJson($url, ['fk_consultorio' => $malo])->assertStatus(422);
        $this->postJson($url, ['fk_consultorio' => $bueno])->assertOk()->assertJsonPath('estado', 'llamado_medico');
    }
}
