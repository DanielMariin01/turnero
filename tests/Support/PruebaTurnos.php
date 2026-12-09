<?php

namespace Tests\Support;

use App\Models\Turno;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Base de las pruebas de los paneles de turnos.
 * Usa SQLite en memoria: nunca toca el MySQL remoto ni SQL Server.
 * Las tablas turno, modulo, consultorio, paciente y users no salen completas de las migraciones del proyecto,
 * así que aquí se arman con las mismas columnas que tiene la base real.
 */
abstract class PruebaTurnos extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crearTablas();
        $this->artisan('migrate', ['--force' => true, '--path' => 'database/migrations/2025_11_19_145955_create_permission_tables.php']);
        $this->artisan('migrate', ['--force' => true, '--path' => 'database/migrations/2026_12_10_100100_create_auditoria_llamados_table.php']);

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->admin = User::create(['name' => 'Admin Prueba', 'cedula' => '1000', 'email' => 'a@prueba.test', 'password' => 'secreto123', 'activo' => true, 'area' => 'administracion']);
        $this->admin->assignRole('admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
    }

    private function crearTablas(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable()->unique();
            $t->string('cedula', 20)->nullable()->unique();
            $t->string('area', 50)->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('modulo', function (Blueprint $t) {
            $t->increments('id_modulo');
            $t->string('nombre');
            $t->string('descripcion')->nullable();
            $t->string('area')->nullable();
            $t->timestamps();
        });

        Schema::create('consultorio', function (Blueprint $t) {
            $t->increments('id_consultorio');
            $t->string('nombre');
            $t->string('ubicacion')->nullable();
            $t->string('area')->nullable();
            $t->timestamps();
        });

        Schema::create('paciente', function (Blueprint $t) {
            $t->increments('id_paciente');
            $t->string('nombre')->nullable();
            $t->string('apellido')->nullable();
            $t->string('tipo_documento')->nullable();
            $t->string('numero_documento')->nullable();
            $t->timestamps();
        });

        Schema::create('turno', function (Blueprint $t) {
            $t->increments('id_turno');
            $t->integer('fk_paciente')->nullable();
            $t->string('numero_turno', 150);
            $t->time('hora');
            $t->date('fecha');
            $t->string('condicion', 250)->nullable();
            $t->string('estado', 250);
            $t->text('observaciones')->nullable();
            $t->integer('fk_consultorio')->nullable();
            $t->integer('fk_consultorio_consulta')->nullable();
            $t->integer('fk_modulo')->nullable();
            $t->string('motivo', 250);
            $t->string('paciente_urgencias', 250)->nullable();
            $t->string('contrato_nit', 20)->nullable();
            $t->string('contrato_nombre', 250)->nullable();
            $t->string('nivel_triage', 2)->nullable();
            $t->string('estado_admisiones', 20)->nullable();
            $t->string('estado_consulta_medica', 20)->nullable();
            $t->string('hora_ingreso_cola', 20)->nullable();
            $t->string('hora_ingreso_consulta_medica', 20)->nullable();
            $t->integer('ingreso_consecutivo')->nullable();
            $t->unsignedInteger('tmpfac_consecutivo')->nullable();
            $t->time('hora_llamado')->nullable();
            $t->time('hora_atendido')->nullable();
            $t->time('hora_llamado_medico')->nullable();
            $t->time('hora_llamado_facturar')->nullable();
            $t->time('hora_finalizacion')->nullable();
            $t->timestamps();
            $t->timestamp('llamado_en')->nullable();
            $t->unsignedBigInteger('fk_users_llamado')->nullable();
            $t->boolean('prioridad_especial')->nullable();
        });
    }

    protected function crearModulo(string $area, string $nombre = 'Módulo 1'): int
    {
        return DB::table('modulo')->insertGetId(['nombre' => $nombre, 'area' => $area]);
    }

    protected function crearConsultorio(string $area, string $nombre = 'Consultorio 1'): int
    {
        return DB::table('consultorio')->insertGetId(['nombre' => $nombre, 'area' => $area]);
    }

    /** @param array<string, mixed> $datos */
    protected function crearTurno(array $datos = []): Turno
    {
        $paciente = DB::table('paciente')->insertGetId(['nombre' => 'Ana', 'apellido' => 'Prueba', 'tipo_documento' => 'CC', 'numero_documento' => '555' . random_int(100, 999)]);

        return Turno::create(array_merge([
            'fk_paciente' => $paciente,
            'numero_turno' => 'A-' . random_int(1, 999),
            'hora' => '08:00:00',
            'fecha' => today()->toDateString(),
            'condicion' => 'Baja',
            'estado' => 'en_espera',
            'motivo' => 'consulta externa',
        ], $datos));
    }
}
