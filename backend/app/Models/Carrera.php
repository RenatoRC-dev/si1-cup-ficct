<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrera extends Model
{
    protected $table = 'CARRERA';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'codigo',
        'nombre',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestionCarreraCupos(): HasMany
    {
        return $this->hasMany(GestionCarreraCupo::class, 'carrera_id');
    }

    public function postulantesPrimeraOpcion(): HasMany
    {
        return $this->hasMany(Postulante::class, 'carrera_primera_id');
    }

    public function postulantesSegundaOpcion(): HasMany
    {
        return $this->hasMany(Postulante::class, 'carrera_segunda_id');
    }

    public function resultadosAdmision(): HasMany
    {
        return $this->hasMany(ResultadoAdmision::class, 'carrera_admitida_id');
    }
}
