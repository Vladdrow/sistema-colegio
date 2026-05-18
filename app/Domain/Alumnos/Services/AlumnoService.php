<?php

namespace App\Domain\Alumnos\Services;

use App\Models\Estudiante;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;

// CU03: Servicio que sincroniza estudiante con sus datos de persona.
class AlumnoService
{
    // CU03: Crea un estudiante junto con su persona.
    public function crear(array $data): void
    {
        // CU03: Asegura que persona y estudiante se creen juntos.
        DB::transaction(function () use ($data) {
            $persona = Persona::create([
                'ci' => $data['ci'],
                'nombres' => $data['nombres'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'],
                'genero' => $data['genero'],
                'fecha_nac' => $data['fecha_nac'],
                'estado' => 1,
            ]);

            // CU03: Crea el estudiante vinculado a la persona.
            Estudiante::create([
                'rude' => $data['rude'],
                'id_persona' => $persona->id_persona,
            ]);

        });
    }

    // CU03: Actualiza datos del estudiante y su persona.
    public function actualizar(Estudiante $alumno, array $data): void
    {
        // CU03: Asegura consistencia entre estudiante y persona.
        DB::transaction(function () use ($alumno, $data) {
            // CU03: Actualiza datos personales del estudiante.
            $alumno->persona->fill([
                'ci' => $data['ci'],
                'nombres' => $data['nombres'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'],
                'genero' => $data['genero'],
                'fecha_nac' => $data['fecha_nac'],
            ])->save();

            $alumno->rude = $data['rude'];
            // CU03: Guarda cambios del estudiante.
            $alumno->save();
        });
    }

    // CU03: Elimina estudiante y persona relacionada.
    public function eliminar(Estudiante $alumno): void
    {
        // CU03: Asegura que ambos registros se eliminen juntos.
        DB::transaction(function () use ($alumno) {
            $persona = $alumno->persona;
            // CU03: Elimina el registro del estudiante.
            $alumno->delete();

            $persona?->delete();
        });
    }
}
