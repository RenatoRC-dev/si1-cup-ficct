<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostulanteRequisito extends Model
{
    protected $table = 'POSTULANTE_REQUISITO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'postulante_id',
        'requisito_id',
        'estado',
        'observacion',
        'validado_por_usuario_id',
        'fecha_validacion',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'fecha_validacion' => 'datetime',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'postulante_id');
    }

    public function requisito(): BelongsTo
    {
        return $this->belongsTo(Requisito::class, 'requisito_id');
    }

    public function validadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'validado_por_usuario_id');
    }
}
