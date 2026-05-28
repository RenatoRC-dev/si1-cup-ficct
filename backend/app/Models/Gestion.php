<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gestion extends Model
{
    protected $table = 'GESTION';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'codigo',
        'nombre',
        'fecha_inicio',
        'fecha_fin',
        'capacidad_maxima_grupo',
        'nota_minima_aprobacion',
        'estado',
        'observacion',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'nota_minima_aprobacion' => 'decimal:2',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestionCarreraCupos(): HasMany
    {
        return $this->hasMany(GestionCarreraCupo::class, 'gestion_id');
    }

    public function gestionMaterias(): HasMany
    {
        return $this->hasMany(GestionMateria::class, 'gestion_id');
    }

    public function postulantes(): HasMany
    {
        return $this->hasMany(Postulante::class, 'gestion_id');
    }

    public function requisitos(): HasMany
    {
        return $this->hasMany(Requisito::class, 'gestion_id');
    }

    public function docentesGestion(): HasMany
    {
        return $this->hasMany(DocenteGestion::class, 'gestion_id');
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'gestion_id');
    }

    public function asignacionesAcademicas(): HasMany
    {
        return $this->hasMany(AsignacionAcademica::class, 'gestion_id');
    }

    public function evaluacionesConfig(): HasMany
    {
        return $this->hasMany(EvaluacionConfig::class, 'gestion_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'gestion_id');
    }

    public function resultadosMateria(): HasMany
    {
        return $this->hasMany(ResultadoMateria::class, 'gestion_id');
    }

    public function resultadosAcademicos(): HasMany
    {
        return $this->hasMany(ResultadoAcademico::class, 'gestion_id');
    }

    public function resultadosAdmision(): HasMany
    {
        return $this->hasMany(ResultadoAdmision::class, 'gestion_id');
    }
}
