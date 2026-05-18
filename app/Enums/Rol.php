<?php

namespace App\Enums;

enum Rol: int
{
    case DIRECTOR = 1;
    case SECRETARIA = 2;
    case ADMIN = 3;
    case ALUMNO = 4;
    case APODERADO = 5;
    case PROFESOR = 6;

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::PROFESOR => 'Profesor',
            self::ALUMNO => 'Alumno',
            self::APODERADO => 'Apoderado',
            self::DIRECTOR => 'Director',
            self::SECRETARIA => 'Secretaria',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN || $this === self::DIRECTOR;
    }

    public function isProfesor(): bool
    {
        return $this === self::PROFESOR;
    }

    public function isAlumno(): bool
    {
        return $this === self::ALUMNO;
    }

    public function isApoderado(): bool
    {
        return $this === self::APODERADO;
    }
}
