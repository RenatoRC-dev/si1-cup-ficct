<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluacionConfig extends Model
{
    protected $table = 'EVALUACION_CONFIG';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'gestion_id',
        'gestion_materia_id',
        'numero_evaluacion',
        'nombre',
        'ponderacion',
        'estado',
        'creado_en',
    ];

    protected $casts = [
        'ponderacion' => 'decimal:2',
        'creado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function gestionMateria(): BelongsTo
    {
        return $this->belongsTo(GestionMateria::class, 'gestion_materia_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'evaluacion_config_id');
    }
}
