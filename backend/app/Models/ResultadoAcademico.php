<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoAcademico extends Model
{
    protected $table = 'RESULTADO_ACADEMICO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'gestion_id',
        'postulante_id',
        'promedio_general',
        'estado',
        'calculado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'promedio_general' => 'decimal:2',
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
}
