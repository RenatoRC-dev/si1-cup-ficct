<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Persona extends Model
{
    protected $table = 'PERSONA';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'ci',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'fecha_nacimiento',
        'sexo',
        'direccion',
        'telefono',
        'correo',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'persona_id');
    }

    public function docente(): HasOne
    {
        return $this->hasOne(Docente::class, 'persona_id');
    }

    public function autoridadAcademica(): HasOne
    {
        return $this->hasOne(AutoridadAcademica::class, 'persona_id');
    }

    public function postulantes(): HasMany
    {
        return $this->hasMany(Postulante::class, 'persona_id');
    }
}
