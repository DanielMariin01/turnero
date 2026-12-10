<?php

namespace Tests\Feature\Paneles;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Support\PruebaTurnos;

class RutaPanelTest extends PruebaTurnos
{
    private function ingresar(array $datos)
    {
        return $this->postJson('/panel/api/ingresar', $datos);
    }

    private function medico(bool $activo = true): User
    {
        Role::findOrCreate('medico', 'web');
        $usuario = User::create(['name' => 'Medico', 'cedula' => '2000', 'password' => 'secreto123', 'activo' => $activo]);
        $usuario->assignRole('medico');

        return $usuario;
    }

    public function test_el_sistema_anterior_lleva_al_panel(): void
    {
        $this->get('/admin')->assertRedirect('/panel');
        $this->get('/admin/urgencias')->assertRedirect('/panel');
        $this->get('/admin/login')->assertRedirect('/panel/login');
    }

    public function test_la_pantalla_de_ingreso_muestra_el_aviso_del_portal(): void
    {
        $this->get('/panel/login')->assertRedirect('/panel'); // ya hay sesión
        auth()->logout();

        $errores = (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['email' => 'El pase venció']));
        $this->withSession(['errors' => $errores])->get('/panel/login')->assertOk()->assertSee('data-error-ingreso="El pase venció"', false);
    }

    public function test_un_usuario_activo_entra_solo_con_su_documento(): void
    {
        auth()->logout();
        $medico = $this->medico();

        $this->ingresar(['cedula' => ' 2000 '])->assertOk()->assertJson(['ok' => true]);
        $this->assertAuthenticatedAs($medico);
    }

    public function test_documento_desconocido_o_usuario_inactivo_no_entran(): void
    {
        auth()->logout();
        $this->medico(activo: false);

        $this->ingresar(['cedula' => '2000'])->assertStatus(422)->assertJsonValidationErrors(['cedula']);
        $this->ingresar(['cedula' => '9999'])->assertStatus(422)->assertJsonValidationErrors(['cedula']);
        $this->ingresar(['cedula' => ''])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_el_administrador_necesita_ademas_la_contrasena_y_puede_salir(): void
    {
        auth()->logout();

        $this->ingresar(['cedula' => '1000'])->assertOk()->assertJson(['requiere_password' => true]);
        $this->assertGuest();
        $this->ingresar(['cedula' => '1000', 'password' => 'mala'])->assertStatus(422)->assertJsonValidationErrors(['password']);
        $this->assertGuest();
        $this->ingresar(['cedula' => '1000', 'password' => 'secreto123'])->assertOk();
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/panel/logout')->assertRedirect('/panel/login');
        $this->assertGuest();
    }

    public function test_se_bloquea_tras_cinco_intentos(): void
    {
        auth()->logout();

        foreach (range(1, 5) as $_) {
            $this->ingresar(['cedula' => '9999'])->assertStatus(422);
        }
        $this->ingresar(['cedula' => '1000'])->assertStatus(429);
    }
}
