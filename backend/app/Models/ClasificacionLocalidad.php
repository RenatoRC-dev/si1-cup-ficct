<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClasificacionLocalidad extends Model
{
    protected $table = 'CLASIFICACION_LOCALIDAD';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'estado',
    ];

    public function ciudades(): HasMany
    {
        return $this->hasMany(Ciudad::class, 'clasificacion_localidad_id');
    }
}
