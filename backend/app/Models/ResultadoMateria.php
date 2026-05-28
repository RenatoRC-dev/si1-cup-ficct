<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoMateria extends Model
{
    protected $table = 'RESULTADO_MATERIA';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'gestion_id',
        'postulante_id',
        'gestion_materia_id',
        'promedio_materia',
        'estado',
        'calculado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'promedio_materia' => 'decimal:2',
        'calculado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'postulante_id');
    }

    public function gestionMateria(): BelongsTo
    {
        return $this->belongsTo(GestionMateria::class, 'gestion_materia_id');
    }
}
