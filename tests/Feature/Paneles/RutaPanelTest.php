<?php

namespace Tests\Feature\Paneles;

use App\Filament\Pages\Auth\LoginDocumento;
use Livewire\Livewire;
use Tests\Support\PruebaTurnos;

class RutaPanelTest extends PruebaTurnos
{
    public function test_el_sistema_anterior_lleva_al_panel(): void
    {
        $this->get('/admin')->assertRedirect('/panel');
        $this->get('/admin/urgencias')->assertRedirect('/panel');
        $this->get('/admin/login')->assertRedirect('/panel/login');
    }

    public function test_login_y_salida_estan_en_panel(): void
    {
        auth()->logout();
        $this->get('/panel/login')->assertOk()->assertSeeLivewire(LoginDocumento::class);

        Livewire::test(LoginDocumento::class)
            ->set('data.cedula', '1000')
            ->call('authenticate')
            ->set('data.password', 'secreto123')
            ->call('authenticate')
            ->assertRedirect('/panel');

        $this->post('/panel/logout')->assertRedirect('/panel/login');
        $this->assertGuest();
    }
}
