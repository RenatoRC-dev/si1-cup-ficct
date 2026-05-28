<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultaVoz extends Model
{
    protected $table = 'CONSULTA_VOZ';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'texto_reconocido',
        'intencion',
        'filtros',
        'resultado_resumen',
        'exitoso',
        'creado_en',
    ];

    protected $casts = [
        'filtros' => 'array',
        'exitoso' => 'boolean',
        'creado_en' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
