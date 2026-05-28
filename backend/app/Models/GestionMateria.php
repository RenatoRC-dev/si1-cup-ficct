<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GestionMateria extends Model
{
    protected $table = 'GESTION_MATERIA';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'gestion_id',
        'materia_id',
        'estado',
        'creado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class, 'materia_id');
    }

    public function grupoMaterias(): HasMany
    {
        return $this->hasMany(GrupoMateria::class, 'gestion_materia_id');
    }

    public function evaluacionesConfig(): HasMany
    {
        return $this->hasMany(EvaluacionConfig::class, 'gestion_materia_id');
    }

    public function resultadosMateria(): HasMany
    {
        return $this->hasMany(ResultadoMateria::class, 'gestion_materia_id');
    }
}
