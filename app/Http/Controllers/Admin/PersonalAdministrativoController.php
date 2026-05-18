<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\Secretaria;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PersonalAdministrativoController extends Controller
{
    public function index(Request $request)
    {
        // CU24: Busca personal administrativo por persona, usuario o rol.
        $search = trim((string) $request->input('search'));
        $rolesAdministrativos = $this->rolesAdministrativos();

        $personal = User::with(['persona', 'secretaria'])
            ->whereIn('id_rol', array_keys($rolesAdministrativos))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('persona', function ($personaQuery) use ($search) {
                            $personaQuery->where('ci', 'like', "%{$search}%")
                                ->orWhere('nombres', 'like', "%{$search}%")
                                ->orWhere('ap_paterno', 'like', "%{$search}%")
                                ->orWhere('ap_materno', 'like', "%{$search}%")
                                ->orWhere('direccion', 'like', "%{$search}%");
                        });
                    });
            })
            ->join('persona', 'persona.id_persona', '=', 'usuario.id_persona')
            ->orderBy('persona.ap_paterno')
            ->orderBy('persona.ap_materno')
            ->orderBy('persona.nombres')
            ->select('usuario.*')
            ->get();

        return view('admin.personal_administrativo.index', compact('personal', 'search'));
    }

    public function create()
    {
        $rolesAdministrativos = $this->rolesAdministrativos();

        return view('admin.personal_administrativo.create', compact('rolesAdministrativos'));
    }

    public function store(Request $request)
    {
        $data = $this->validarPersonal($request);

        // CU24 y CU01: Usa transaccion para crear persona, usuario y secretaria si corresponde.
        DB::transaction(function () use ($data) {
            $persona = Persona::create([
                'ci' => $data['ci'],
                'nombres' => $data['nombre'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'] ?? null,
                'direccion' => $data['direccion'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'fecha_nac' => $data['fecha_nac'],
                'genero' => $data['genero'] ?? null,
                'estado' => 1,
            ]);

            User::create([
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'id_rol' => (int) $data['id_rol'],
                'id_persona' => $persona->id_persona,
                'estado' => 1,
            ]);

            $this->sincronizarSecretaria($persona->id_persona, (int) $data['id_rol']);
        });

        return redirect()->route('admin.personal-administrativo.index')
            ->with('mensaje', 'Personal administrativo registrado exitosamente.')
            ->with('icono', 'success');
    }

    public function edit(User $personalAdministrativo)
    {
        $this->asegurarRolAdministrativo($personalAdministrativo);
        $personalAdministrativo->load(['persona', 'secretaria']);
        $rolesAdministrativos = $this->rolesAdministrativos();

        return view('admin.personal_administrativo.edit', compact('personalAdministrativo', 'rolesAdministrativos'));
    }

    public function update(Request $request, User $personalAdministrativo)
    {
        $this->asegurarRolAdministrativo($personalAdministrativo);
        $personalAdministrativo->load('persona');

        $data = $this->validarPersonal($request, $personalAdministrativo);

        DB::transaction(function () use ($personalAdministrativo, $data) {
            $personalAdministrativo->persona->fill([
                'ci' => $data['ci'],
                'nombres' => $data['nombre'],
                'ap_paterno' => $data['ap_paterno'],
                'ap_materno' => $data['ap_materno'] ?? null,
                'direccion' => $data['direccion'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'fecha_nac' => $data['fecha_nac'],
                'genero' => $data['genero'] ?? null,
            ])->save();

            $personalAdministrativo->username = $data['username'];
            $personalAdministrativo->email = $data['email'] ?? null;
            $personalAdministrativo->id_rol = (int) $data['id_rol'];
            $personalAdministrativo->estado = 1;

            if (!empty($data['password'])) {
                $personalAdministrativo->password = Hash::make($data['password']);
            }

            $personalAdministrativo->save();

            $this->sincronizarSecretaria($personalAdministrativo->id_persona, (int) $data['id_rol']);
        });

        return redirect()->route('admin.personal-administrativo.index')
            ->with('mensaje', 'Personal administrativo actualizado exitosamente.')
            ->with('icono', 'success');
    }

    public function destroy(User $personalAdministrativo)
    {
        // CU24: Si en la BD existen dependencias, se rechaza por integridad referencial.
        try {
            DB::transaction(function () use ($personalAdministrativo) {
                $this->asegurarRolAdministrativo($personalAdministrativo);
                $personalAdministrativo->load(['persona', 'secretaria']);

                $persona = $personalAdministrativo->persona;
                $personalAdministrativo->secretaria?->delete();
                $personalAdministrativo->delete();
                $persona?->delete();
            });
        } catch (QueryException $e) {
            return redirect()->route('admin.personal-administrativo.index')
                ->with('mensaje', 'No se puede eliminar. El personal administrativo tiene registros asociados.')
                ->with('icono', 'error');
        }

        return redirect()->route('admin.personal-administrativo.index')
            ->with('mensaje', 'Personal administrativo eliminado exitosamente.')
            ->with('icono', 'success');
    }

    private function validarPersonal(Request $request, ?User $usuario = null): array
    {
        return $request->validate([
            'ci' => [
                'required',
                'string',
                'max:15',
                Rule::unique('persona', 'ci')->ignore($usuario?->id_persona, 'id_persona'),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'ap_paterno' => ['required', 'string', 'max:50'],
            'ap_materno' => ['nullable', 'string', 'max:50'],
            'genero' => ['nullable', 'in:M,F'],
            'fecha_nac' => ['required', 'date'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:15'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('usuario', 'email')->ignore($usuario?->id_usuario, 'id_usuario'),
            ],
            'id_rol' => ['required', Rule::in(array_keys($this->rolesAdministrativos()))],
            'username' => [
                'required',
                'string',
                'max:100',
                Rule::unique('usuario', 'username')->ignore($usuario?->id_usuario, 'id_usuario'),
            ],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ], [
            'ci.unique' => 'Ya existe una persona con ese CI.',
            'id_rol.in' => 'Seleccione un rol administrativo valido.',
        ]);
    }

    private function rolesAdministrativos(): array
    {
        return [
            Rol::DIRECTOR->value => Rol::DIRECTOR->label(),
            Rol::ADMIN->value => Rol::ADMIN->label(),
            Rol::SECRETARIA->value => Rol::SECRETARIA->label(),
        ];
    }

    private function sincronizarSecretaria(int $idPersona, int $idRol): void
    {
        if ($idRol === Rol::SECRETARIA->value) {
            Secretaria::firstOrCreate(['id_persona' => $idPersona]);
            return;
        }

        Secretaria::where('id_persona', $idPersona)->delete();
    }

    private function asegurarRolAdministrativo(User $usuario): void
    {
        abort_unless(array_key_exists((int) $usuario->id_rol, $this->rolesAdministrativos()), 404);
    }
}
