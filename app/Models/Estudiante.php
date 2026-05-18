<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $table = 'estudiante';
    protected $primaryKey = 'id_estudiante';
    public $timestamps = false;

    protected $fillable = [
        'rude',
        'id_persona',
    ];

    protected $appends = [
        'id_alumno',
        'ci',
        'nombres',
        'ap_paterno',
        'ap_materno',
        'genero',
        'fecha_nac',
    ];

    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    public function usuario()
    {
        return $this->hasOne(User::class, 'id_persona', 'id_persona');
    }

    public function getIdAlumnoAttribute(): int
    {
        return $this->id_estudiante;
    }

    public function getCiAttribute(): ?string
    {
        return $this->persona?->ci;
    }

    public function getNombresAttribute(): ?string
    {
        return $this->persona?->nombres;
    }

    public function getApPaternoAttribute(): ?string
    {
        return $this->persona?->ap_paterno;
    }

    public function getApMaternoAttribute(): ?string
    {
        return $this->persona?->ap_materno;
    }

    public function getGeneroAttribute(): ?string
    {
        return $this->persona?->genero;
    }

    public function getFechaNacAttribute()
    {
        return $this->persona?->fecha_nac;
    }
}
