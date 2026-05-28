<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Postulante extends Model
{
    protected $table = 'POSTULANTE';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'gestion_id',
        'persona_id',
        'ciudad_id',
        'codigo_registro',
        'colegio_procedencia',
        'carrera_primera_id',
        'carrera_segunda_id',
        'estado',
        'observacion',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function ciudad(): BelongsTo
    {
        return $this->belongsTo(Ciudad::class, 'ciudad_id');
    }

    public function carreraPrimera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_primera_id');
    }

    public function carreraSegunda(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_segunda_id');
    }

    public function postulanteRequisitos(): HasMany
    {
        return $this->hasMany(PostulanteRequisito::class, 'postulante_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'postulante_id');
    }

    public function grupoPostulante(): HasOne
    {
        return $this->hasOne(GrupoPostulante::class, 'postulante_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'postulante_id');
    }

    public function resultadosMateria(): HasMany
    {
        return $this->hasMany(ResultadoMateria::class, 'postulante_id');
    }

    public function resultadoAcademico(): HasOne
    {
        return $this->hasOne(ResultadoAcademico::class, 'postulante_id');
    }

    public function resultadoAdmision(): HasOne
    {
        return $this->hasOne(ResultadoAdmision::class, 'postulante_id');
    }
}
