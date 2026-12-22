<?php

namespace Tests\Feature\Paneles;

use App\Models\User;
use App\Models\VideoInstitucional;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Support\PruebaTurnos;

/** API administrativa del panel nuevo: usuarios, módulos, consultorios, videos, historial y reportes. */
class ApiAdminTest extends PruebaTurnos
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('videos_institucionales', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 150);
            $t->string('archivo');
            $t->boolean('activo')->default(true);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });
    }

    private function usuarioConRol(string $rol): User
    {
        Role::findOrCreate($rol, 'web');
        $u = User::create(['name' => "Usuario $rol", 'cedula' => (string) random_int(10000, 99999), 'password' => 'x12345678', 'activo' => true]);
        $u->assignRole($rol);

        return $u;
    }

    /* ───────── permisos ───────── */

    public function test_solo_admin_entra_a_los_catalogos_y_videos(): void
    {
        $this->actingAs($this->usuarioConRol('medico'));

        foreach (['usuarios', 'modulos', 'consultorios'] as $r) {
            $this->getJson("/panel/api/admin/recursos/$r")->assertStatus(403);
        }
        $this->getJson('/panel/api/admin/videos')->assertStatus(403);
        $this->getJson('/panel/api/admin/turnos/reportes')->assertStatus(403);
        $this->getJson('/panel/api/admin/turnos/historial')->assertStatus(403);
        $this->getJson('/panel/api/admin/recursos/inventado')->assertStatus(404);
    }

    public function test_historial_tambien_lo_ve_admisiones_consulta_externa_pero_reportes_no(): void
    {
        $this->actingAs($this->usuarioConRol('admisiones_consultaExterna'));

        $this->getJson('/panel/api/admin/turnos/historial')->assertOk();
        $this->getJson('/panel/api/admin/turnos/reportes')->assertStatus(403);
        $this->getJson('/panel/api/admin/recursos/usuarios')->assertStatus(403);
    }

    public function test_yo_lista_los_paneles_administrativos_del_admin(): void
    {
        $ids = array_column($this->getJson('/panel/api/yo')->json('paneles'), 'id');

        foreach (['usuarios', 'modulos', 'consultorios', 'videos', 'historial', 'reportes'] as $id) {
            $this->assertContains($id, $ids);
        }
    }

    /* ───────── usuarios ───────── */

    public function test_crear_usuario_cifra_la_contrasena_y_asigna_roles(): void
    {
        $r = $this->postJson('/panel/api/admin/recursos/usuarios', [
            'name' => 'Ana Torres', 'cedula' => '123456', 'area' => 'urgencias', 'roles' => ['admin'], 'activo' => true,
            'password' => 'clave12345', 'password_confirmation' => 'clave12345',
        ])->assertStatus(201);

        $u = User::find($r->json('id'));
        $this->assertTrue(Hash::check('clave12345', $u->password));
        $this->assertSame(['admin'], $u->roles->pluck('name')->all());
        $this->assertSame('urgencias', $u->area);
    }

    public function test_crear_usuario_sin_rol_admin_no_pide_contrasena(): void
    {
        Role::findOrCreate('medico', 'web');

        $r = $this->postJson('/panel/api/admin/recursos/usuarios', [
            'name' => 'Luis Perez', 'cedula' => '654321', 'area' => 'urgencias', 'roles' => ['medico'], 'activo' => true,
        ])->assertStatus(201);

        $u = User::find($r->json('id'));
        $this->assertNotEmpty($u->password);
        $this->assertSame(['medico'], $u->roles->pluck('name')->all());
    }

    public function test_crear_usuario_valida_documento_unico_area_rol_y_contrasena(): void
    {
        $this->postJson('/panel/api/admin/recursos/usuarios', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'cedula', 'area', 'roles']);
        $this->postJson('/panel/api/admin/recursos/usuarios', ['roles' => ['admin']])->assertStatus(422)->assertJsonValidationErrors(['password']);

        $base = ['name' => 'X', 'cedula' => '1000', 'area' => 'urgencias', 'roles' => ['admin'], 'password' => 'clave12345', 'password_confirmation' => 'clave12345'];
        $this->postJson('/panel/api/admin/recursos/usuarios', $base)->assertStatus(422)->assertJsonValidationErrors(['cedula']); // 1000 ya es del admin
        $this->postJson('/panel/api/admin/recursos/usuarios', ['cedula' => '2000', 'area' => 'otra'] + $base)->assertStatus(422)->assertJsonValidationErrors(['area']);
        $this->postJson('/panel/api/admin/recursos/usuarios', ['cedula' => '2000', 'roles' => ['rol_falso']] + $base)->assertStatus(422);
        $this->postJson('/panel/api/admin/recursos/usuarios', ['cedula' => '2000', 'password_confirmation' => 'otra'] + $base)->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_editar_usuario_sin_contrasena_la_conserva(): void
    {
        $u = $this->usuarioConRol('medico');
        $antes = $u->password;

        $this->putJson("/panel/api/admin/recursos/usuarios/{$u->id}", [
            'name' => 'Nombre nuevo', 'cedula' => $u->cedula, 'area' => 'consulta_externa', 'roles' => ['admin'], 'activo' => false,
        ])->assertOk();

        $u->refresh();
        $this->assertSame('Nombre nuevo', $u->name);
        $this->assertSame($antes, $u->password);
        $this->assertFalse((bool) $u->activo);
        $this->assertSame(['admin'], $u->roles->pluck('name')->all());
    }

    public function test_no_se_puede_eliminar_el_propio_usuario(): void
    {
        $this->deleteJson("/panel/api/admin/recursos/usuarios/{$this->admin->id}")->assertStatus(409);
        $this->assertNotNull(User::find($this->admin->id));

        $otro = $this->usuarioConRol('medico');
        $this->deleteJson("/panel/api/admin/recursos/usuarios/{$otro->id}")->assertOk();
        $this->assertNull(User::find($otro->id));
    }

    /* ───────── módulos y consultorios ───────── */

    public function test_modulos_crud(): void
    {
        $id = $this->postJson('/panel/api/admin/recursos/modulos', ['nombre' => 'Ventanilla 9', 'descripcion' => 'Prueba'])->assertStatus(201)->json('id');
        $this->postJson('/panel/api/admin/recursos/modulos', ['descripcion' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['nombre']);

        $this->putJson("/panel/api/admin/recursos/modulos/$id", ['nombre' => 'Ventanilla 10'])->assertOk();
        $this->assertSame(['Ventanilla 10'], array_column($this->getJson('/panel/api/admin/recursos/modulos')->json('data'), 'nombre'));

        $this->deleteJson("/panel/api/admin/recursos/modulos/$id")->assertOk();
        $this->assertSame([], $this->getJson('/panel/api/admin/recursos/modulos')->json('data'));
    }

    public function test_consultorios_crud_valida_el_area(): void
    {
        $this->postJson('/panel/api/admin/recursos/consultorios', ['nombre' => 'C1', 'area' => 'inventada'])->assertStatus(422)->assertJsonValidationErrors(['area']);

        $id = $this->postJson('/panel/api/admin/recursos/consultorios', ['nombre' => 'C1', 'ubicacion' => 'Piso 2', 'area' => 'urgencias'])->assertStatus(201)->json('id');
        $fila = $this->getJson('/panel/api/admin/recursos/consultorios')->json('data.0');
        $this->assertSame(['C1', 'Piso 2', 'urgencias'], [$fila['nombre'], $fila['ubicacion'], $fila['area']]);

        $this->deleteJson("/panel/api/admin/recursos/consultorios/$id")->assertOk();
    }

    /* ───────── videos ───────── */

    public function test_videos_subir_ordenar_activar_y_borrar(): void
    {
        Storage::fake('local');

        $a = $this->post('/panel/api/admin/videos', ['titulo' => 'Uno', 'archivo' => UploadedFile::fake()->create('uno.mp4', 100, 'video/mp4')], ['Accept' => 'application/json'])->assertStatus(201)->json('id');
        $b = $this->post('/panel/api/admin/videos', ['titulo' => 'Dos', 'archivo' => UploadedFile::fake()->create('dos.webm', 100, 'video/webm')], ['Accept' => 'application/json'])->assertStatus(201)->json('id');

        $va = VideoInstitucional::find($a);
        $this->assertSame([1, 2], [$va->orden, VideoInstitucional::find($b)->orden]); // el nuevo queda al final
        Storage::disk('local')->assertExists($va->archivo);

        $this->putJson('/panel/api/admin/videos/orden', ['ids' => [$b, $a]])->assertOk();
        $this->assertSame([$b, $a], array_column($this->getJson('/panel/api/admin/videos')->json('data'), 'id'));

        $this->putJson("/panel/api/admin/videos/$a/activo", ['activo' => false])->assertOk();
        $this->assertFalse((bool) VideoInstitucional::find($a)->activo);

        $this->deleteJson("/panel/api/admin/videos/$a")->assertOk();
        Storage::disk('local')->assertMissing($va->archivo);
    }

    public function test_videos_rechaza_otros_tipos_de_archivo(): void
    {
        Storage::fake('local');

        $this->post('/panel/api/admin/videos', ['titulo' => 'Malo', 'archivo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['archivo']);
        $this->post('/panel/api/admin/videos', ['archivo' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4')], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors(['titulo']);
    }

    public function test_videos_reemplazar_el_archivo_borra_el_anterior(): void
    {
        Storage::fake('local');

        $id = $this->post('/panel/api/admin/videos', ['titulo' => 'Uno', 'archivo' => UploadedFile::fake()->create('uno.mp4', 10, 'video/mp4')], ['Accept' => 'application/json'])->json('id');
        $viejo = VideoInstitucional::find($id)->archivo;

        $this->post("/panel/api/admin/videos/$id", ['titulo' => 'Uno B', 'archivo' => UploadedFile::fake()->create('nuevo.mp4', 10, 'video/mp4')], ['Accept' => 'application/json'])->assertOk();

        $video = VideoInstitucional::find($id);
        $this->assertSame('Uno B', $video->titulo);
        $this->assertNotSame($viejo, $video->archivo);
        Storage::disk('local')->assertMissing($viejo);
        Storage::disk('local')->assertExists($video->archivo);
    }

    /* ───────── historial y reportes ───────── */

    public function test_historial_filtra_por_documento_fecha_y_estado_y_pagina(): void
    {
        $a = $this->crearTurno(['fecha' => '2026-01-10', 'estado' => 'atendido']);
        $b = $this->crearTurno(['fecha' => '2026-02-10', 'estado' => 'en_espera']);
        $this->crearTurno(['fecha' => '2026-03-10', 'estado' => 'en_espera']);
        $doc = $b->paciente->numero_documento;

        $ids = fn (string $q) => array_column($this->getJson("/panel/api/admin/turnos/historial?$q")->assertOk()->json('data'), 'id');

        $this->assertCount(3, $ids(''));
        $this->assertSame([$b->id_turno], $ids("documento=$doc"));
        $this->assertSame([$a->id_turno], $ids('desde=2026-01-01&hasta=2026-01-31'));
        $this->assertCount(2, $ids('estado=en_espera'));
        $this->assertSame(3, $this->getJson('/panel/api/admin/turnos/historial?por_pagina=5')->json('paginacion.total'));
        $this->getJson('/panel/api/admin/turnos/historial?por_pagina=7')->assertStatus(422);
    }

    public function test_historial_editar_turno_valida_areas_y_conserva_el_estado_si_viene_vacio(): void
    {
        $modulo = $this->crearModulo('consulta_externa');
        $ajeno = $this->crearModulo('oncologia');
        $turno = $this->crearTurno(['estado' => 'llamado']);
        $url = "/panel/api/admin/turnos/historial/{$turno->id_turno}";

        $this->putJson($url, ['fk_modulo' => $ajeno])->assertStatus(422);
        $this->putJson($url, ['estado' => 'atendido'])->assertStatus(422); // atendido no es editable aquí
        $this->putJson($url, ['fk_modulo' => $modulo, 'observaciones' => 'Corregido', 'estado' => ''])->assertOk();

        $turno->refresh();
        $this->assertSame($modulo, (int) $turno->fk_modulo);
        $this->assertSame('Corregido', $turno->observaciones);
        $this->assertSame('llamado', $turno->estado);
    }

    public function test_reportes_es_solo_lectura_y_muestra_las_horas(): void
    {
        $turno = $this->crearTurno(['hora_llamado' => '08:10:00', 'hora_finalizacion' => '08:40:00']);

        $r = $this->getJson('/panel/api/admin/turnos/reportes')->assertOk();
        $this->assertFalse($r->json('definicion.editable'));
        $this->assertSame('08:40:00', $r->json('data.0.hora_finalizacion'));
        $this->assertContains('hora_llamado_facturar', array_column($r->json('definicion.columnas'), 'campo'));

        $this->putJson("/panel/api/admin/turnos/reportes/{$turno->id_turno}", ['observaciones' => 'x'])->assertStatus(404);
        $this->deleteJson("/panel/api/admin/turnos/reportes/{$turno->id_turno}")->assertStatus(405);
    }
}
