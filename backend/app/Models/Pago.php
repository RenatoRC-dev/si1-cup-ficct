<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'PAGO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'postulante_id',
        'pasarela_pago_id',
        'monto',
        'moneda',
        'codigo_transaccion',
        'referencia_externa',
        'url_comprobante',
        'estado',
        'fecha_solicitud',
        'fecha_confirmacion',
        'respuesta_pasarela',
        'confirmado_por_usuario_id',
        'observacion',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha_solicitud' => 'datetime',
        'fecha_confirmacion' => 'datetime',
        'respuesta_pasarela' => 'array',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'postulante_id');
    }

    public function pasarelaPago(): BelongsTo
    {
        return $this->belongsTo(PasarelaPago::class, 'pasarela_pago_id');
    }

    public function confirmadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'confirmado_por_usuario_id');
    }
}
