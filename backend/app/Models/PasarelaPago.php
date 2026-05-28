<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PasarelaPago extends Model
{
    protected $table = 'PASARELA_PAGO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'proveedor',
        'ambiente',
        'estado',
        'creado_en',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'pasarela_pago_id');
    }
}
