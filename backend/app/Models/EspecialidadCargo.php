<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EspecialidadCargo extends Model
{
    protected $table = 'ESPECIALIDAD_CARGO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'tipo',
        'descripcion',
        'estado',
        'creado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function docenteEspecialidades(): HasMany
    {
        return $this->hasMany(DocenteEspecialidad::class, 'especialidad_cargo_id');
    }

    public function autoridadCargos(): HasMany
    {
        return $this->hasMany(AutoridadCargo::class, 'especialidad_cargo_id');
    }
}
