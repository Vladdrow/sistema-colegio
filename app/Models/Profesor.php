<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profesor extends Model
{
    protected $table = 'profesor';
    protected $primaryKey = 'id_profesor';
    public $timestamps = false;

    protected $fillable = [
        'rda',
        'id_persona',
    ];

    protected $appends = [
        'ci',
        'nombre',
        'nombres',
        'ap_paterno',
        'ap_materno',
        'direccion',
        'genero',
        'fecha_nac',
        'telefono',
        'correo',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function usuario()
    {
        return $this->hasOne(User::class, 'id_persona', 'id_persona');
    }

    public function permiso()
    {
        return $this->hasOne(ProfesorPermiso::class, 'id_profesor', 'id_profesor');
    }

    public function getNombreAttribute(): ?string
    {
        return $this->persona?->nombres;
    }

    public function getNombresAttribute(): ?string
    {
        return $this->persona?->nombres;
    }

    public function getCiAttribute(): ?string
    {
        return $this->persona?->ci;
    }

    public function getApPaternoAttribute(): ?string
    {
        return $this->persona?->ap_paterno;
    }

    public function getApMaternoAttribute(): ?string
    {
        return $this->persona?->ap_materno;
    }

    public function getDireccionAttribute(): ?string
    {
        return $this->persona?->direccion;
    }

    public function getGeneroAttribute(): ?string
    {
        return $this->persona?->genero;
    }

    public function getFechaNacAttribute()
    {
        return $this->persona?->fecha_nac;
    }

    public function getTelefonoAttribute(): ?string
    {
        return $this->persona?->telefono;
    }

    public function getCorreoAttribute(): ?string
    {
        return $this->usuario?->email;
    }
}
