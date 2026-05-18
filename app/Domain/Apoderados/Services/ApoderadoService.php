<?php

namespace App\Domain\Apoderados\Services;

use App\Enums\Rol;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// CU04: Servicio relacionado con tutor/apoderado y sus hijos.
class ApoderadoService
{
    // CU04 y CU01: Resuelve un tutor desde el username del usuario.
    public function resolverPorUsername(string $username): ?object
    {
        $usuario = DB::table('usuario')
            ->where('username', $username)
            ->where('id_rol', Rol::APODERADO->value)
            ->first();

        if (!$usuario) {
            return null;
        }

        return DB::table('tutor')
            ->where('id_persona', $usuario->id_persona)
            ->select('tutor.*', DB::raw('tutor.id_tutor as id_apoderado'))
            ->first();
    }

    // CU04: Obtiene los hijos vinculados a un tutor desde la ultima matricula de cada estudiante.
    public function obtenerHijosDeApoderado(int $idApoderado): Collection
    {
        return $this->consultaEstudiantesConTutores()
            ->where('m.id_tutor', $idApoderado)
            ->get()
            ->map(fn ($hijo) => $this->agregarNombreCompleto($hijo));
    }

    // CU04: Obtiene todos los estudiantes con sus tutores para vista administrativa.
    public function obtenerTodosLosHijosConApoderados(): Collection
    {
        return $this->consultaEstudiantesConTutores()
            ->get()
            ->map(fn ($hijo) => $this->agregarNombreCompleto($hijo));
    }

    private function consultaEstudiantesConTutores()
    {
        $ultimasMatriculas = DB::table('matricula')
            ->selectRaw('MAX(id_matricula) as id_matricula')
            ->groupBy('id_estudiante');

        return DB::table('estudiante as e')
            ->join('persona as pe', 'pe.id_persona', '=', 'e.id_persona')
            ->join('matricula as m', 'm.id_estudiante', '=', 'e.id_estudiante')
            ->joinSub($ultimasMatriculas, 'um', function ($join) {
                $join->on('um.id_matricula', '=', 'm.id_matricula');
            })
            ->leftJoin('tutor as t', 't.id_tutor', '=', 'm.id_tutor')
            ->leftJoin('persona as pt', 'pt.id_persona', '=', 't.id_persona')
            ->select(
                'e.id_estudiante',
                DB::raw('e.id_estudiante as id_alumno'),
                'e.rude',
                'pe.ci',
                'pe.nombres',
                'pe.ap_paterno',
                'pe.ap_materno',
                'm.id_tutor',
                DB::raw("CONCAT_WS(' ', pt.nombres, pt.ap_paterno, pt.ap_materno) as apoderados"),
                DB::raw("CONCAT_WS(': ', CONCAT_WS(' ', pt.nombres, pt.ap_paterno, pt.ap_materno), 'Tutor') as apoderados_detalle")
            )
            ->orderBy('pe.ap_paterno')
            ->orderBy('pe.ap_materno')
            ->orderBy('pe.nombres');
    }

    private function agregarNombreCompleto(object $hijo): object
    {
        $hijo->nombre_completo = trim(
            $hijo->nombres . ' ' . $hijo->ap_paterno . ' ' . $hijo->ap_materno
        );

        $hijo->parentesco = 'Tutor';

        return $hijo;
    }
}
