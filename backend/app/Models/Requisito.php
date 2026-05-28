<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requisito extends Model
{
    protected $table = 'REQUISITO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'gestion_id',
        'nombre',
        'descripcion',
        'obligatorio',
        'estado',
        'creado_en',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
        'creado_en' => 'datetime',
    ];

    public function gestion(): BelongsTo
    {
        return $this->belongsTo(Gestion::class, 'gestion_id');
    }

    public function postulanteRequisitos(): HasMany
    {
        return $this->hasMany(PostulanteRequisito::class, 'requisito_id');
    }
}
