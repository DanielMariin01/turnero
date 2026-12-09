<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de quién llamó a cada paciente. Una fila por cada llamado (no se sobrescribe).
 * Guarda copia del nombre, documento y rol del usuario para que el registro no cambie si luego se edita el usuario.
 * Sin llaves foráneas, para no bloquear tablas en producción.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_llamados', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fk_turno')->index();
            $table->string('numero_turno', 30)->nullable();
            $table->unsignedBigInteger('fk_users')->nullable()->index();
            $table->string('usuario_nombre')->nullable();
            $table->string('usuario_documento', 20)->nullable();
            $table->string('usuario_roles')->nullable();
            $table->string('tipo_usuario', 20)->default('otro'); // medico | admisiones | otro
            $table->string('tipo_llamado', 30);                  // llamado | llamado_medico | llamado_facturar | rellamado
            $table->unsignedBigInteger('fk_modulo')->nullable();
            $table->unsignedBigInteger('fk_consultorio')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('llamado_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_llamados');
    }
};
