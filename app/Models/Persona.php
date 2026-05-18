<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Datos personales compartidos por usuarios, profesores, estudiantes y tutores.
class Persona extends Model
{
    protected $table = 'persona';
    protected $primaryKey = 'id_persona';

    protected $fillable = [
        'ci',
        'nombres',
        'ap_paterno',
        'ap_materno',
        'direccion',
        'telefono',
        'fecha_nac',
        'genero',
        'estado',
    ];

    protected $casts = [
        'fecha_nac' => 'date',
    ];

    public function usuario()
    {
        return $this->hasOne(User::class, 'id_persona', 'id_persona');
    }

    public function profesor()
    {
        return $this->hasOne(Profesor::class, 'id_persona', 'id_persona');
    }

    public function estudiante()
    {
        return $this->hasOne(Estudiante::class, 'id_persona', 'id_persona');
    }

    public function tutor()
    {
        return $this->hasOne(Tutor::class, 'id_persona', 'id_persona');
    }

    public function secretaria()
    {
        return $this->hasOne(Secretaria::class, 'id_persona', 'id_persona');
    }
}
