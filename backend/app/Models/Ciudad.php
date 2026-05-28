<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ciudad extends Model
{
    protected $table = 'CIUDAD';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'clasificacion_localidad_id',
        'nombre',
        'estado',
    ];

    public function clasificacionLocalidad(): BelongsTo
    {
        return $this->belongsTo(ClasificacionLocalidad::class, 'clasificacion_localidad_id');
    }

    public function postulantes(): HasMany
    {
        return $this->hasMany(Postulante::class, 'ciudad_id');
    }
}
