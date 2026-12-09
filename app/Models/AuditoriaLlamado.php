<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditoriaLlamado extends Model
{
    protected $table = 'auditoria_llamados';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['llamado_at' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'fk_users');
    }
}
