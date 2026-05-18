<?php

namespace App\Domain\Profesores\Services;

use App\Models\Profesor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// CU02 y CU01: Servicio para reglas de docente, usuario y permisos.
class ProfesorService
{
    // CU02 y CU01: Elimina docente y limpia datos academicos relacionados.
    public function eliminarProfesor(Profesor $profesor): void
    {
        // CU02 y CU01: Ejecuta la eliminacion completa en una transaccion.
        DB::transaction(function () use ($profesor) {
            // CU02: Guarda el id del docente para limpiar relaciones.
            $pid = $profesor->id_profesor;

            // CU02: En la BD nueva, las asignaciones reemplazan materia_curso_gestion.
            if (Schema::hasTable('asignacion') && Schema::hasColumn('asignacion', 'id_profesor')) {
                $asignaciones = DB::table('asignacion')
                    ->where('id_profesor', $pid)
                    ->pluck('id_asignacion');

                if ($asignaciones->isNotEmpty() && Schema::hasTable('horario')) {
                    DB::table('horario')
                        ->whereIn('id_asignacion', $asignaciones)
                        ->delete();
                }

                // CU02: Elimina asignaciones academicas del docente.
                DB::table('asignacion')
                    ->where('id_profesor', $pid)
                    ->delete();
            }

            // CU02: Elimina especialidades del docente cuando la tabla existe.
            if (Schema::hasTable('profesor_especialidad')) {
                DB::table('profesor_especialidad')
                    ->where('id_profesor', $pid)
                    ->delete();
            }

            $persona = $profesor->persona;

            // CU02: Elimina el docente.
            $profesor->delete();

            // CU01: El usuario y la persona se eliminan despues del docente para respetar FKs.
            $profesor->usuario?->delete();
            $persona?->delete();
        });
    }

    // CU02: Crea permiso inicial para controlar acceso del docente a horario.
    public function crearPermisoDefecto(Profesor $profesor): void
    {
        // La BD nueva administra accesos con permiso, rol_permiso y usuario_permiso.
    }

    // CU01 y CU02: Genera username por defecto para docente sin usuario.
    public function generarUsernameDefault(Profesor $profesor): string
    {
        return 'profesor_' . str_pad((string) $profesor->id_profesor, 3, '0', STR_PAD_LEFT);
    }

    // CU01 y CU02: Genera password por defecto para docente sin usuario.
    public function generarPasswordDefault(Profesor $profesor): string
    {
        return 'prof' . str_pad((string) $profesor->id_profesor, 3, '0', STR_PAD_LEFT);
    }
}
