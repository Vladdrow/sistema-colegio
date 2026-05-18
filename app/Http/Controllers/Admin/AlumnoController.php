<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Alumnos\Services\AlumnoService;
use App\Http\Controllers\Controller;
use App\Models\Estudiante as Alumno;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// CU03: Controlador para gestionar estudiantes.
class AlumnoController extends Controller
{
    // CU03: Inyecta el servicio que crea, actualiza y elimina estudiantes.
    public function __construct(
        protected AlumnoService $alumnoService
    ) {}

    // CU03: Lista todos los estudiantes registrados.
    public function index()
    {
        // CU03: Carga estudiantes con su persona asociada.
        $alumnos = Alumno::with('persona')
            ->join('persona', 'persona.id_persona', '=', 'estudiante.id_persona')
            ->orderBy('persona.ap_paterno')
            ->orderBy('persona.ap_materno')
            ->orderBy('persona.nombres')
            ->select('estudiante.*')
            ->get();

        // CU03: Muestra la vista de listado de estudiantes.
        return view('admin.alumnos.index', compact('alumnos'));
    }

    // CU03: Abre formulario para registrar estudiante.
    public function create()
    {
        // CU03: Devuelve la vista de creacion de estudiante.
        return view('admin.alumnos.create');
    }

    // CU03: Guarda estudiante y su persona.
    public function store(Request $request)
    {
        // CU03: Valida datos personales del estudiante.
        $data = $request->validate([
            'ci' => ['required', 'string', 'max:15', 'unique:persona,ci'],
            'rude' => ['required', 'string', 'max:50', 'unique:estudiante,rude'],
            'nombres' => ['required', 'string', 'max:100'],
            'ap_paterno' => ['required', 'string', 'max:50'],
            'ap_materno' => ['required', 'string', 'max:50'],
            'genero' => ['required', Rule::in(['F', 'M'])],
            'fecha_nac' => ['required', 'date'],
        ]);

        // CU03: Crea alumno en el servicio.
        $this->alumnoService->crear($data);

        // CU03: Redirige al listado con mensaje de exito.
        return redirect()->route('admin.alumnos.index')
            ->with('mensaje', 'Alumno creado exitosamente.')
            ->with('icono', 'success');
    }

    // CU03: Abre formulario para editar estudiante.
    public function edit($id)
    {
        // CU03: Busca estudiante con su persona.
        $alumno = Alumno::with('persona')->findOrFail($id);

        // CU03: Muestra vista de edicion.
        return view('admin.alumnos.edit', compact('alumno'));
    }

    // CU03: Actualiza estudiante y su persona.
    public function update(Request $request, $id)
    {
        // CU03: Obtiene estudiante con persona asociada.
        $alumno = Alumno::with('persona')->findOrFail($id);

        // CU03: Valida datos personales editables.
        $data = $request->validate([
            'ci' => ['required', 'string', 'max:15', Rule::unique('persona', 'ci')->ignore($alumno->id_persona, 'id_persona')],
            'rude' => ['required', 'string', 'max:50', Rule::unique('estudiante', 'rude')->ignore($alumno->id_estudiante, 'id_estudiante')],
            'nombres' => ['required', 'string', 'max:100'],
            'ap_paterno' => ['required', 'string', 'max:50'],
            'ap_materno' => ['required', 'string', 'max:50'],
            'genero' => ['required', Rule::in(['F', 'M'])],
            'fecha_nac' => ['required', 'date'],
        ]);

        // CU03: Actualiza alumno en el servicio.
        $this->alumnoService->actualizar($alumno, $data);

        // CU03: Redirige al listado con mensaje de exito.
        return redirect()->route('admin.alumnos.index')
            ->with('mensaje', 'Alumno actualizado exitosamente.')
            ->with('icono', 'success');
    }

    // CU03: Elimina estudiante y su persona.
    public function destroy($id)
    {
        // CU03: Busca estudiante antes de eliminar.
        $alumno = Alumno::with('persona')->findOrFail($id);

        // CU03: Intenta eliminar alumno y persona asociada.
        try {
            $this->alumnoService->eliminar($alumno);
        } catch (QueryException $e) {
            // CU03: Informa si el estudiante tiene registros relacionados.
            return redirect()->route('admin.alumnos.index')
                ->with('mensaje', 'No se puede eliminar el alumno porque tiene registros relacionados en el sistema.')
                ->with('icono', 'error');
        }

        // CU03: Redirige al listado con mensaje de eliminacion correcta.
        return redirect()->route('admin.alumnos.index')
            ->with('mensaje', 'Alumno eliminado exitosamente.')
            ->with('icono', 'success');
    }
}
