<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoridadCargo extends Model
{
    protected $table = 'AUTORIDAD_CARGO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'autoridad_academica_id',
        'especialidad_cargo_id',
        'creado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function autoridadAcademica(): BelongsTo
    {
        return $this->belongsTo(AutoridadAcademica::class, 'autoridad_academica_id');
    }

    public function especialidadCargo(): BelongsTo
    {
        return $this->belongsTo(EspecialidadCargo::class, 'especialidad_cargo_id');
    }
}
