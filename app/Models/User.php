<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// CU01: Modelo principal de usuarios y credenciales del sistema.
class User extends Authenticatable
{
    // CU01: Habilita factory y notificaciones para el usuario.
    use HasFactory, Notifiable;

    // CU01: Tabla real donde se guardan los usuarios.
    protected $table = 'usuario';
    // CU01: Llave primaria de la tabla usuario.
    protected $primaryKey = 'id_usuario';
    // CU01: La tabla usuario de la BD ordenada conserva auditoria basica.
    public $timestamps = true;

    // CU01: Campos permitidos para crear o actualizar usuarios.
    protected $fillable = [
        'username',
        'email',
        'password',
        'id_rol',
        'id_persona',
        'estado',
    ];

    // CU01: Campos ocultos cuando el usuario se serializa.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // CU01: Convierte password usando hashing automatico de Laravel.
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    // CU01: Devuelve el enum del rol del usuario.
    public function rol(): Rol
    {
        return Rol::tryFrom((int) $this->id_rol) ?? Rol::ADMIN;
    }

    // CU01: Persona asociada al usuario autenticado.
    public function persona()
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    // CU02: Docente asociado cuando el usuario pertenece al rol profesor.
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

    public function getNameAttribute(): string
    {
        return trim(($this->persona?->nombres ?? '') . ' ' . ($this->persona?->ap_paterno ?? '') . ' ' . ($this->persona?->ap_materno ?? ''))
            ?: $this->username;
    }

    public function getCiAttribute(): ?string
    {
        return $this->persona?->ci;
    }

    public function getNombreAttribute(): ?string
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

    public function getDireccionAttribute(): ?string
    {
        return $this->persona?->direccion;
    }

    public function getTelefonoAttribute(): ?string
    {
        return $this->persona?->telefono;
    }

    public function getFechaNacAttribute()
    {
        return $this->persona?->fecha_nac;
    }

    public function getGeneroAttribute(): ?string
    {
        return $this->persona?->genero;
    }

    // CU01: Devuelve el nombre legible del rol.
    public function getRolNombreAttribute(): string
    {
        return $this->rol()->label();
    }

    // CU01: Verifica si el usuario es administrador.
    public function isAdmin(): bool
    {
        return $this->rol()->isAdmin();
    }

    // CU01 y CU02: Verifica si el usuario es profesor.
    public function isProfesor(): bool
    {
        return $this->rol()->isProfesor();
    }

    // CU01 y CU03: Verifica si el usuario es alumno.
    public function isAlumno(): bool
    {
        return $this->rol()->isAlumno();
    }

    // CU01 y CU04: Verifica si el usuario es apoderado/tutor.
    public function isApoderado(): bool
    {
        return $this->rol()->isApoderado();
    }
}
