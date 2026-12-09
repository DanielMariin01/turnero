<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Solo crea una tabla nueva; no modifica ninguna tabla existente.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos_institucionales', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->string('archivo', 255);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos_institucionales');
    }
};
