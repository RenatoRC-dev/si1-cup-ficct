<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsignacionAcademica extends Model
{
    protected $table = 'ASIGNACION_ACADEMICA';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'gestion_id',
        'grupo_materia_id',
        'docente_gestion_id',
        'aula_id',
        'bloque_horario_id',
        'dia_semana',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function grupoMateria(): BelongsTo
    {
        return $this->belongsTo(GrupoMateria::class, 'grupo_materia_id');
    }

    public function docenteGestion(): BelongsTo
    {
        return $this->belongsTo(DocenteGestion::class, 'docente_gestion_id');
    }

    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class, 'aula_id');
    }

    public function bloqueHorario(): BelongsTo
    {
        return $this->belongsTo(BloqueHorario::class, 'bloque_horario_id');
    }
}
