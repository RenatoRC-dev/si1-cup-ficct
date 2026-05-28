<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usuario extends Model
{
    protected $table = 'USUARIO';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'persona_id',
        'username',
        'password_hash',
        'estado',
        'intentos_fallidos',
        'max_intentos',
        'bloqueado_en',
        'ultimo_acceso',
        'debe_cambiar_password',
        'creado_en',
        'actualizado_en',
    ];

    protected $casts = [
        'bloqueado_en' => 'datetime',
        'ultimo_acceso' => 'datetime',
        'debe_cambiar_password' => 'boolean',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function usuarioRoles(): HasMany
    {
        return $this->hasMany(UsuarioRol::class, 'usuario_id');
    }

    public function postulanteRequisitosValidados(): HasMany
    {
        return $this->hasMany(PostulanteRequisito::class, 'validado_por_usuario_id');
    }

    public function pagosConfirmados(): HasMany
    {
        return $this->hasMany(Pago::class, 'confirmado_por_usuario_id');
    }

    public function calificacionesRegistradas(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'registrado_por_usuario_id');
    }

    public function consultasVoz(): HasMany
    {
        return $this->hasMany(ConsultaVoz::class, 'usuario_id');
    }

    public function bitacoras(): HasMany
    {
        return $this->hasMany(Bitacora::class, 'usuario_id');
    }
}
