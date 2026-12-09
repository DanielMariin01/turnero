<?php

namespace App\Models;

use App\Observers\TurnoLlamadoObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(TurnoLlamadoObserver::class)]
class Turno extends Model
{

    protected $table = 'turno';
    protected $primaryKey = 'id_turno';

    protected $fillable = [
        'fk_paciente',
        'numero_turno',
        'motivo',
        'hora',
        'fecha',
        'condicion',
        'estado',
        'fk_consultorio',
        'fk_modulo',
        'observaciones',
        'paciente_urgencias',
        'llamado_en',
        'hora_llamado',
        'hora_atendido',
        'hora_llamado_medico',
        'hora_llamado_facturar',
        'hora_finalizacion',
        'contrato_nit',
        'contrato_nombre',
        'prioridad_especial',
        'nivel_triage',
        'estado_admisiones',
        'estado_consulta_medica',
        'ingreso_consecutivo',
        'tmpfac_consecutivo',
        'hora_ingreso_cola',
        'fk_consultorio_consulta',
        'hora_ingreso_consulta_medica',
        'fk_users_llamado',
    ];

    public function scopeHoy($query)
    {
        return $query->whereDate('fecha', now());
    }


    public function paciente()
    {
        return $this->belongsTo(Paciente::class, 'fk_paciente', 'id_paciente');
    }

    public function consultorio()
    {
        return $this->belongsTo(Consultorio::class, 'fk_consultorio', 'id_consultorio');
    }

    public function modulo()
    {
        return $this->belongsTo(Modulo::class, 'fk_modulo', 'id_modulo');
    }


    public function getPrioridadTextoAttribute()
    {
        return match ($this->condicion) {
            'movilidad_reducida', 'adulto_mayor', 'gestante' => 'Alta',
            'acompañado_con_un_menor' => 'Media',
            default => 'Baja',
        };
    }

    public function usuarioLlamo()
    {
        return $this->belongsTo(User::class, 'fk_users_llamado');
    }

    public function consultorioConsulta()
    {
        return $this->belongsTo(Consultorio::class, 'fk_consultorio_consulta', 'id_consultorio');
    }
}
