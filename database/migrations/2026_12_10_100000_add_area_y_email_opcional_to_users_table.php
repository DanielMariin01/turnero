<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El ingreso pasa a ser con número de documento (columna cedula, que ya existe y es única).
 * - Agrega "area" (donde trabaja el usuario).
 * - El correo deja de ser obligatorio (se conserva si ya existe; el índice único admite varios NULL).
 * No borra ni cambia datos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('area', 50)->nullable();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }
};
