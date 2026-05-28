<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoAdmision extends Model
{
    protected $table = 'RESULTADO_ADMISION';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'gestion_id',
        'postulante_id',
        'estado',
        'carrera_admitida_id',
        'opcion_admision',
        'puntaje_admision',
        'orden_merito',
        'publicado',
        'publicado_en',
        'observacion',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'puntaje_admision' => 'decimal:2',
        'publicado' => 'boolean',
        'publicado_en' => 'datetime',
        'creado_en' => 'datetime',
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

    public function carreraAdmitida(): BelongsTo
    {
        return $this->belongsTo(Carrera::class, 'carrera_admitida_id');
    }
}
