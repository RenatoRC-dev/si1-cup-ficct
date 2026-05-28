<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    protected $table = 'TURNO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'estado',
    ];

    public function bloquesHorario(): HasMany
    {
        return $this->hasMany(BloqueHorario::class, 'turno_id');
    }
}
