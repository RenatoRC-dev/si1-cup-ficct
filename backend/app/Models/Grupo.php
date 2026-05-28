<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    protected $table = 'GRUPO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'gestion_id',
        'codigo',
        'nombre',
        'capacidad_maxima',
        'estado',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function grupoMaterias(): HasMany
    {
        return $this->hasMany(GrupoMateria::class, 'grupo_id');
    }

    public function grupoPostulantes(): HasMany
    {
        return $this->hasMany(GrupoPostulante::class, 'grupo_id');
    }
}
