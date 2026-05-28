<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocenteGestion extends Model
{
    protected $table = 'DOCENTE_GESTION';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'docente_id',
        'gestion_id',
        'estado_contratacion',
        'max_grupos_asignables',
        'fecha_contratacion',
        'observacion',
        'creado_en',
    ];

    protected $casts = [
        'fecha_contratacion' => 'date',
        'creado_en' => 'datetime',
    ];

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function asignacionesAcademicas(): HasMany
    {
        return $this->hasMany(AsignacionAcademica::class, 'docente_gestion_id');
    }
}
