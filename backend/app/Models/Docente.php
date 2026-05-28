<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Docente extends Model
{
    protected $table = 'DOCENTE';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'persona_id',
        'codigo_docente',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function docenteEspecialidades(): HasMany
    {
        return $this->hasMany(DocenteEspecialidad::class, 'docente_id');
    }

    public function docentesGestion(): HasMany
    {
        return $this->hasMany(DocenteGestion::class, 'docente_id');
    }

    public function docenteMaterias(): HasMany
    {
        return $this->hasMany(DocenteMateria::class, 'docente_id');
    }
}
