<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocenteEspecialidad extends Model
{
    protected $table = 'DOCENTE_ESPECIALIDAD';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'docente_id',
        'especialidad_cargo_id',
        'creado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }

    public function especialidadCargo(): BelongsTo
    {
        return $this->belongsTo(EspecialidadCargo::class, 'especialidad_cargo_id');
    }
}
