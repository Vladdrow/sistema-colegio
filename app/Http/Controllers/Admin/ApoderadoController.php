<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Estudiante as Alumno;
use App\Models\Persona;
use App\Models\Tutor as Apoderado;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

// CU04: Controlador para gestionar tutores/apoderados y sus estudiantes vinculados.
class ApoderadoController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $apoderados = Apoderado::with(['persona', 'usuario'])
            ->when($search, function ($query) use ($search) {
                $query->whereHas('persona', function ($personaQuery) use ($search) {
                    $personaQuery->where('ci', 'like', "%{$search}%")
                        ->orWhere('nombres', 'like', "%{$search}%")
                        ->orWhere('ap_paterno', 'like', "%{$search}%")
                        ->orWhere('ap_materno', 'like', "%{$search}%");
                })
                    ->orWhereHas('usuario', function ($usuarioQuery) use ($search) {
                        $usuarioQuery->where('username', 'like', "%{$search}%");
                    })
                    ->orWhereExists(function ($subQuery) use ($search) {
                        $subQuery->selectRaw('1')
                            ->from('matricula as m')
                            ->join('estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
                            ->join('persona as pe', 'pe.id_persona', '=', 'e.id_persona')
                            ->whereColumn('m.id_tutor', 'tutor.id_tutor')
                            ->where(function ($studentQuery) use ($search) {
                                $studentQuery->where('pe.ci', 'like', "%{$search}%")
                                    ->orWhere('pe.nombres', 'like', "%{$search}%")
                                    ->orWhere('pe.ap_paterno', 'like', "%{$search}%")
                                    ->orWhere('pe.ap_materno', 'like', "%{$search}%");
                            });
                    });
            })
            ->join('persona', 'persona.id_persona', '=', 'tutor.id_persona')
            ->orderBy('persona.ap_paterno')
            ->orderBy('persona.ap_materno')
            ->orderBy('persona.nombres')
            ->select('tutor.*')
            ->get();

        return view('admin.apoderados.index', compact('apoderados', 'search'));
    }

    public function create(Request $request)
    {
        $alumnos = $this->alumnosParaSeleccion($request->input('alumno'));
        $parentescosTutor = $this->parentescosTutor();

        return view('admin.apoderados.create', compact('alumnos', 'parentescosTutor'));
    }

    public function store(Request $request)
    {
        $data = $this->validarApoderado($request);
        $credenciales = $this->validarCredenciales($request);
        $alumnos = $this->validarAlumnos($request);
        $parentescos = $this->validarParentescos($request);

        DB::transaction(function () use ($data, $credenciales, $alumnos, $parentescos) {
            $persona = Persona::create([
                'ci' => $data['ci'],
                'nombres' => $data['nombres'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'],
                'genero' => $data['genero'],
                'fecha_nac' => $data['fecha_nac'],
                'telefono' => $data['telefono'],
                'estado' => 1,
            ]);

            $apoderado = Apoderado::create([
                'id_persona' => $persona->id_persona,
            ]);

            User::create([
                'username' => $credenciales['username'],
                'password' => Hash::make($credenciales['password']),
                'id_rol' => Rol::APODERADO->value,
                'id_persona' => $persona->id_persona,
                'estado' => 1,
            ]);

            $this->sincronizarAlumnos($apoderado, $alumnos, $parentescos);
        });

        return redirect()->route('admin.apoderados.index')
            ->with('mensaje', 'Tutor registrado exitosamente.')
            ->with('icono', 'success');
    }

    public function edit(Apoderado $apoderado)
    {
        $apoderado->load(['persona', 'usuario']);
        $alumnos = $this->alumnosParaSeleccion(null);
        $usuario = $apoderado->usuarioConsulta();
        $parentescosTutor = $this->parentescosTutor();

        return view('admin.apoderados.edit', compact('apoderado', 'alumnos', 'usuario', 'parentescosTutor'));
    }

    public function update(Request $request, Apoderado $apoderado)
    {
        $apoderado->load(['persona', 'usuario']);

        $data = $this->validarApoderado($request, $apoderado);
        $usuarioActual = $apoderado->usuarioConsulta();
        $credenciales = $this->validarCredenciales($request, $usuarioActual);
        $alumnos = $this->validarAlumnos($request);
        $parentescos = $this->validarParentescos($request);

        DB::transaction(function () use ($apoderado, $data, $credenciales, $alumnos, $parentescos) {
            $apoderado->persona->fill([
                'ci' => $data['ci'],
                'nombres' => $data['nombres'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'],
                'genero' => $data['genero'],
                'fecha_nac' => $data['fecha_nac'],
                'telefono' => $data['telefono'],
            ])->save();

            $usuario = $apoderado->usuarioConsulta();

            if (!$usuario) {
                $usuario = User::create([
                    'username' => $credenciales['username'],
                    'password' => Hash::make($credenciales['password'] ?: 'tutor' . $apoderado->id_tutor),
                    'id_rol' => Rol::APODERADO->value,
                    'id_persona' => $apoderado->id_persona,
                    'estado' => 1,
                ]);
            } else {
                $usuario->username = $credenciales['username'];
                $usuario->id_rol = Rol::APODERADO->value;
                $usuario->id_persona = $apoderado->id_persona;
                $usuario->estado = 1;

                if (!empty($credenciales['password'])) {
                    $usuario->password = Hash::make($credenciales['password']);
                }

                $usuario->save();
            }

            $this->sincronizarAlumnos($apoderado, $alumnos, $parentescos);
        });

        return redirect()->route('admin.apoderados.index')
            ->with('mensaje', 'Tutor actualizado exitosamente.')
            ->with('icono', 'success');
    }

    public function destroy(Apoderado $apoderado)
    {
        if ($this->tieneEstudiantesMatriculados($apoderado)) {
            return redirect()->route('admin.apoderados.index')
                ->with('mensaje', 'No se puede eliminar. El tutor tiene estudiantes matriculados.')
                ->with('icono', 'error');
        }

        try {
            DB::transaction(function () use ($apoderado) {
                $apoderado->load(['persona', 'usuario']);
                $usuario = $apoderado->usuarioConsulta();
                $persona = $apoderado->persona;

                $apoderado->delete();
                $usuario?->delete();
                $persona?->delete();
            });
        } catch (QueryException $e) {
            return redirect()->route('admin.apoderados.index')
                ->with('mensaje', 'No se puede eliminar el tutor porque tiene registros asociados.')
                ->with('icono', 'error');
        }

        return redirect()->route('admin.apoderados.index')
            ->with('mensaje', 'Tutor eliminado exitosamente.')
            ->with('icono', 'success');
    }

    private function validarApoderado(Request $request, ?Apoderado $apoderado = null): array
    {
        return $request->validate([
            'ci' => [
                'required',
                'string',
                'max:15',
                Rule::unique('persona', 'ci')->ignore($apoderado?->id_persona, 'id_persona'),
            ],
            'nombres' => ['required', 'string', 'max:100'],
            'ap_paterno' => ['required', 'string', 'max:50'],
            'ap_materno' => ['required', 'string', 'max:50'],
            'genero' => ['required', Rule::in(['M', 'F'])],
            'fecha_nac' => ['required', 'date'],
            'telefono' => ['required', 'string', 'max:15'],
        ], [
            'ci.unique' => 'Ya existe una persona con ese CI.',
        ]);
    }

    private function validarCredenciales(Request $request, ?User $usuario = null): array
    {
        return $request->validate([
            'username' => [
                'required',
                'string',
                'max:100',
                Rule::unique('usuario', 'username')->ignore($usuario?->id_usuario, 'id_usuario'),
            ],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ]);
    }

    private function validarAlumnos(Request $request): array
    {
        $data = $request->validate([
            'alumnos' => ['nullable', 'array'],
            'alumnos.*' => ['integer', 'exists:estudiante,id_estudiante'],
        ], [
            'alumnos.*.exists' => 'Uno de los estudiantes seleccionados no existe.',
        ]);

        return array_values(array_unique($data['alumnos'] ?? []));
    }

    private function validarParentescos(Request $request): array
    {
        if (! $this->usaParentescoTutor()) {
            return [];
        }

        $data = $request->validate([
            'parentescos' => ['nullable', 'array'],
            'parentescos.*' => ['nullable', 'integer', Rule::exists('parentesco_tutor', 'id_parentesco_tutor')],
        ]);

        return collect($data['parentescos'] ?? [])
            ->filter(fn ($idParentesco) => filled($idParentesco))
            ->mapWithKeys(fn ($idParentesco, $idEstudiante) => [(int) $idEstudiante => (int) $idParentesco])
            ->all();
    }

    private function sincronizarAlumnos(Apoderado $apoderado, array $alumnos, array $parentescos): void
    {
        $idsNuevos = collect($alumnos);
        $idsParaVincular = $idsNuevos->all();

        if (! $idsParaVincular) {
            return;
        }

        foreach ($idsParaVincular as $idEstudiante) {
            $valores = ['m.id_tutor' => $apoderado->id_tutor];

            if ($this->usaParentescoTutor()) {
                $valores['m.id_parentesco_tutor'] = $parentescos[(int) $idEstudiante] ?? null;
            }

            $this->queryUltimasMatriculas()
                ->where('m.id_estudiante', $idEstudiante)
                ->update($valores);
        }
    }

    private function alumnosParaSeleccion(?string $search = null)
    {
        $search = trim((string) $search);

        return Alumno::query()
            ->with('persona')
            ->join('persona', 'persona.id_persona', '=', 'estudiante.id_persona')
            ->joinSub($this->subqueryUltimasMatriculas(), 'um', function ($join) {
                $join->on('um.id_estudiante', '=', 'estudiante.id_estudiante');
            })
            ->join('matricula as m', 'm.id_matricula', '=', 'um.id_matricula')
            ->when($this->usaParentescoTutor(), function ($query) {
                $query->leftJoin('parentesco_tutor as pt', 'pt.id_parentesco_tutor', '=', 'm.id_parentesco_tutor');
            })
            ->when($search, function ($query) use ($search) {
                $query->whereHas('persona', function ($personaQuery) use ($search) {
                    $personaQuery->where('ci', 'like', "%{$search}%")
                        ->orWhere('nombres', 'like', "%{$search}%")
                        ->orWhere('ap_paterno', 'like', "%{$search}%")
                        ->orWhere('ap_materno', 'like', "%{$search}%");
                });
            })
            ->orderBy('persona.ap_paterno')
            ->orderBy('persona.ap_materno')
            ->orderBy('persona.nombres')
            ->select(array_merge([
                'estudiante.*',
                'm.id_matricula',
                'm.estado as estado_matricula',
                'm.id_tutor',
            ], $this->selectParentescoTutor()))
            ->limit(120)
            ->get();
    }

    private function tieneEstudiantesMatriculados(Apoderado $apoderado): bool
    {
        return DB::table('matricula')
            ->where('id_tutor', $apoderado->id_tutor)
            ->exists();
    }

    private function idsEstudiantesVinculados(int $idTutor)
    {
        return $this->queryUltimasMatriculas()
            ->where('m.id_tutor', $idTutor)
            ->pluck('m.id_estudiante')
            ->unique()
            ->values();
    }

    private function queryUltimasMatriculas()
    {
        return DB::table('matricula as m')
            ->joinSub($this->subqueryUltimasMatriculas(), 'um', function ($join) {
                $join->on('um.id_matricula', '=', 'm.id_matricula');
            });
    }

    private function subqueryUltimasMatriculas()
    {
        return DB::table('matricula')
            ->selectRaw('id_estudiante, MAX(id_matricula) as id_matricula')
            ->groupBy('id_estudiante');
    }

    private function usaParentescoTutor(): bool
    {
        return Schema::hasTable('parentesco_tutor')
            && Schema::hasColumn('matricula', 'id_parentesco_tutor');
    }

    private function parentescosTutor()
    {
        if (! $this->usaParentescoTutor()) {
            return collect();
        }

        $columnaNombre = $this->columnaNombreParentesco();

        return DB::table('parentesco_tutor')
            ->select('id_parentesco_tutor', DB::raw($columnaNombre . ' as nombre'))
            ->orderBy($columnaNombre)
            ->get();
    }

    private function selectParentescoTutor(): array
    {
        if (! $this->usaParentescoTutor()) {
            return [];
        }

        $columnaNombre = $this->columnaNombreParentesco();

        return [
            'm.id_parentesco_tutor',
            DB::raw('pt.' . $columnaNombre . ' as parentesco_tutor'),
        ];
    }

    private function columnaNombreParentesco(): string
    {
        foreach (['descripcion', 'nombre', 'tipo'] as $columna) {
            if (Schema::hasColumn('parentesco_tutor', $columna)) {
                return $columna;
            }
        }

        return 'id_parentesco_tutor';
    }
}
